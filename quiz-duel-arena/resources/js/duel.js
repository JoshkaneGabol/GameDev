import { showToast, toastForReason } from './toast';

const app = document.getElementById('duel-app');

if (app) {
    const stateUrl = app.dataset.stateUrl;
    const answerUrlTemplate = app.dataset.answerUrlTemplate;
    const resultsUrl = app.dataset.resultsUrl;
    const roomCode = app.dataset.roomCode;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Cache all DOM refs once — avoids repeated querySelector calls
    const countdown = document.getElementById('countdown');
    const progressText = document.getElementById('progress-text');
    const questionBox = document.getElementById('question-box');
    const answerForm = document.getElementById('answer-form');
    const answerInput = document.getElementById('answer-input');
    const submitBtn = answerForm?.querySelector('button[type="submit"]');
    const feedback = document.getElementById('feedback');
    const choiceButtons = document.getElementById('choice-buttons');
    const hp1 = document.getElementById('hp1');
    const hp2 = document.getElementById('hp2');
    const hpBar1 = document.getElementById('hp-bar-1');
    const hpBar2 = document.getElementById('hp-bar-2');
    const presenceBadge = document.getElementById('duel-presence-badge');

    let state = null;
    let currentQuestionStartedAt = Date.now();
    let pollHandle = null;
    let pendingSubmission = false;
    let wsConnected = false;
    let renderPending = false;
    // Performance optimization: Debounce rapid state changes
    let stateUpdateTimeout = null;
    const debouncedRenderQuestion = (nextState) => {
        if (stateUpdateTimeout) {
            clearTimeout(stateUpdateTimeout);
        }

        stateUpdateTimeout = setTimeout(() => {
            renderQuestion(nextState);
            stateUpdateTimeout = null;
        }, 16); // ~60fps debounce
    };

    // Memory management: Clean up on page unload
    window.addEventListener('beforeunload', () => {
        if (pollHandle) {
            clearInterval(pollHandle);
        }
        if (stateUpdateTimeout) {
            clearTimeout(stateUpdateTimeout);
        }

        // Clean up audio pool
        Object.values(audioPool).forEach(pool => {
            pool.forEach(audio => {
                audio.pause();
                audio.src = '';
            });
        });

        // Clean up button pool
        buttonPool.length = 0;
    });
    // Track previous render values to skip no-op DOM writes
    let lastHp1 = null;
    let lastHp2 = null;
    let lastRenderedQuestionId = null;
    let lastFeedbackMessage = null;
    let lastFeedbackTone = null;
    let lastPresenceCount = null;
    // Guard against stacking Pusher state_change listeners on reconnect
    let pusherListenerBound = false;

    // ── Sound Effects ──────────────────────────────────────────────────
    // Preload all sounds at startup so they play instantly without delay
    const soundPaths = {
        correct: '/sounds/correct.mp3',
        incorrect: '/sounds/incorrect.mp3',
        countdown: '/sounds/countdown.mp3',
        question: '/sounds/question.mp3',
        victory: '/sounds/victory.mp3',
        defeat: '/sounds/defeat.mp3',
    };

    // Object pool for audio elements to reduce GC pressure
    const audioPool = {};
    const maxPoolSize = 3; // Limit pool size to prevent memory bloat

    for (const [key, path] of Object.entries(soundPaths)) {
        audioPool[key] = [];
        for (let i = 0; i < maxPoolSize; i++) {
            const audio = new Audio(path);
            audio.preload = 'auto';
            audio.volume = 0.8; // Default volume
            audioPool[key].push(audio);
        }
    }

    // Unlock audio on first user interaction (required by browser autoplay policy)
    let audioUnlocked = false;
    const unlockAudio = () => {
        if (audioUnlocked) return;
        audioUnlocked = true;

        // Unlock all audio instances in the pool
        Object.values(audioPool).forEach(pool => {
            pool.forEach(audio => {
                audio.volume = 0;
                audio.play().then(() => {
                    audio.pause();
                    audio.currentTime = 0;
                    audio.volume = 0.8;
                }).catch(() => {});
            });
        });

        document.removeEventListener('click', unlockAudio);
        document.removeEventListener('keydown', unlockAudio);
        document.removeEventListener('touchstart', unlockAudio);
    };
    document.addEventListener('click', unlockAudio);
    document.addEventListener('keydown', unlockAudio);
    document.addEventListener('touchstart', unlockAudio);

    // Optimized sound playing with object pooling
    const playSound = (name) => {
        if (!window.soundEnabled || !audioPool[name]) return;

        // Find an available audio instance from the pool
        const pool = audioPool[name];
        let audio = pool.find(a => a.paused || a.ended);

        if (!audio) {
            // If no available instance, use the first one (will interrupt if playing)
            audio = pool[0];
            if (!audio.paused) {
                audio.pause();
                audio.currentTime = 0;
            }
        }

        // Apply current volume setting
        audio.volume = (window.volumeLevel || 80) / 100;

        audio.currentTime = 0;
        audio.play().catch(() => {
            // Silently handle play failures (e.g., browser restrictions)
        });
    };


    const setPresenceBadge = (count) => {
        // Skip DOM write if count hasn't changed
        if (!presenceBadge || count === lastPresenceCount) return;
        lastPresenceCount = count;

        if (count > 1) {
            scheduleDOMUpdate(presenceBadge, 'textContent', 'Opponent online');
            scheduleDOMUpdate(presenceBadge, 'className', 'rounded-full border border-emerald-400/30 bg-emerald-400/10 px-3 py-1 text-emerald-200');
            return;
        }

        scheduleDOMUpdate(presenceBadge, 'textContent', 'Opponent offline');
        scheduleDOMUpdate(presenceBadge, 'className', 'rounded-full border border-white/10 bg-white/5 px-3 py-1 text-stone-300');
    };

    const setFeedback = (message, tone = 'neutral') => {
        // Skip style recalc if nothing actually changed
        if (message === lastFeedbackMessage && tone === lastFeedbackTone) return;
        lastFeedbackMessage = message;
        lastFeedbackTone = tone;

        scheduleDOMUpdate(feedback, 'textContent', message || '');
        let className = 'mt-4 text-center font-semibold';
        if (tone === 'success') {
            className += ' text-emerald-300';
        } else if (tone === 'error') {
            className += ' text-red-300';
        } else {
            className += ' text-stone-300';
        }
        scheduleDOMUpdate(feedback, 'className', className);
    };

    // ── Disconnect helpers ─────────────────────────────────────────────

    const disableAnswerControls = (reason) => {
        if (answerInput) answerInput.disabled = true;
        // Use cached submitBtn ref — no querySelectorAll on each call
        if (submitBtn) submitBtn.disabled = true;
        choiceButtons?.querySelectorAll('button').forEach((btn) => { btn.disabled = true; });
        if (reason) setFeedback(reason, 'error');
    };

    const enableAnswerControls = () => {
        if (!state?.canAnswer) return;
        if (answerInput) answerInput.disabled = false;
        if (submitBtn) submitBtn.disabled = false;
        choiceButtons?.querySelectorAll('button').forEach((btn) => { btn.disabled = false; });
    };


    const handleDisconnect = () => {
        if (!wsConnected) {
            return;
        }
        wsConnected = false;
        showToast('Connection lost. Switched to fallback mode.', 'warning', 5000);
        setFeedback('Disconnected. You can still answer and play, but updates may be delayed.', 'neutral');
        // Try to reconnect after a delay
        setTimeout(() => {
            connectEcho();
        }, 5000);
        startPolling();
    };

    const handleReconnect = () => {
        if (wsConnected) {
            return;
        }

        wsConnected = true;
        // No sync badge
        showToast('Reconnected!', 'success');
        enableAnswerControls();
        setFeedback('');
        stopPolling();
    };

    // ── Render helpers ─────────────────────────────────────────────────

    // Use requestAnimationFrame for batched DOM updates to prevent layout thrashing
    let renderFrameRequested = false;
    const scheduledUpdates = new Map();

    const scheduleDOMUpdate = (element, property, value) => {
        if (!scheduledUpdates.has(element)) {
            scheduledUpdates.set(element, new Map());
        }
        scheduledUpdates.get(element).set(property, value);

        if (!renderFrameRequested) {
            renderFrameRequested = true;
            requestAnimationFrame(() => {
                // Batch all scheduled updates in a single frame
                for (const [elem, updates] of scheduledUpdates) {
                    for (const [prop, val] of updates) {
                        if (prop === 'textContent') {
                            elem.textContent = val;
                        } else if (prop === 'className') {
                            elem.className = val;
                        } else if (prop.startsWith('style.')) {
                            const styleProp = prop.substring(6);
                            elem.style[styleProp] = val;
                        } else {
                            elem[prop] = val;
                        }
                    }
                }
                scheduledUpdates.clear();
                renderFrameRequested = false;
            });
        }
    };

    const renderBars = (room) => {
        // Only write to the DOM when values actually change — avoids layout thrash on every poll tick
        if (room.playerOne.hp !== lastHp1) {
            lastHp1 = room.playerOne.hp;
            scheduleDOMUpdate(hp1, 'textContent', room.playerOne.hp);
            scheduleDOMUpdate(hpBar1, 'style.width', `${room.playerOne.hp}%`);
        }
        if (room.playerTwo.hp !== lastHp2) {
            lastHp2 = room.playerTwo.hp;
            scheduleDOMUpdate(hp2, 'textContent', room.playerTwo.hp);
            scheduleDOMUpdate(hpBar2, 'style.width', `${room.playerTwo.hp}%`);
        }
    };

    // Object pool for choice buttons to reduce DOM creation overhead
    const buttonPool = [];
    const maxButtonPoolSize = 10;

    const createChoiceButton = (choice) => {
        // Try to reuse a button from the pool
        let button = buttonPool.pop();

        if (!button) {
            // Create new button if pool is empty
            button = document.createElement('button');
            button.type = 'button';
            button.className = 'rounded-2xl border border-white/10 bg-black/20 px-4 py-3 text-left hover:bg-white/10';
        }

        // Reset button state
        button.textContent = choice;
        button.disabled = pendingSubmission || !state?.canAnswer;

        // Remove existing event listeners to prevent duplicates
        const newButton = button.cloneNode(true);
        newButton.addEventListener('click', () => submitAnswer(choice));

        return newButton;
    };

    // Return buttons to pool when they're no longer needed
    const returnButtonToPool = (button) => {
        if (buttonPool.length < maxButtonPoolSize) {
            // Clean up the button before pooling
            button.textContent = '';
            button.disabled = false;
            button.removeEventListener('click', button.click);
            buttonPool.push(button);
        }
    };

    const renderQuestion = (nextState) => {
        const previousQuestionId = state?.currentQuestion?.id;
        state = nextState;
        renderBars(nextState.room);

        if (nextState.status === 'finished') {
            if (nextState.isDraw) {
                countdown.textContent = 'Duel finished in a draw.';
            } else {
                countdown.textContent = `${nextState.winner?.name || 'A player'} wins the duel.`;
                if (nextState.winner && nextState.winner.id === window?.userId) {
                    playSound('victory');
                } else {
                    playSound('defeat');
                }
            }
            progressText.textContent = 'Match complete';
            questionBox.classList.add('hidden');
            answerForm.classList.add('hidden');
            choiceButtons.classList.add('hidden');
            window.setTimeout(() => {
                window.location.href = nextState.resultsUrl || resultsUrl;
            }, 1200);
            return;
        }

        const question = nextState.currentQuestion;
        progressText.textContent = question
            ? `Question ${nextState.progress.current} of ${nextState.progress.total}`
            : 'Preparing next round';

        if (!question) {
            countdown.textContent = 'Waiting for the next question...';
            questionBox.classList.add('hidden');
            answerForm.classList.add('hidden');
            choiceButtons.classList.add('hidden');
            if (nextState.lastRoundResult) {
                setFeedback(nextState.lastRoundResult.message, nextState.lastRoundResult.tone || 'neutral');
            } else {
                setFeedback('', 'neutral');
            }
            return;
        }

        const questionChanged = previousQuestionId !== question.id;
        if (questionChanged) {
            currentQuestionStartedAt = Date.now();
            playSound('question');

            // Only rebuild question DOM when question actually changes — avoids reflow on every poll tick
            lastRenderedQuestionId = question.id;
            questionBox.classList.remove('hidden');

            // Use more efficient DOM manipulation
            const questionType = questionBox.querySelector('.question-type');
            const questionText = questionBox.querySelector('.question-text');

            if (!questionType) {
                questionBox.innerHTML = `
                    <div class="question-type text-xs uppercase tracking-[0.25em] text-stone-400">${question.type.replace('_', ' ')}</div>
                    <div class="question-text mt-3 text-2xl font-bold">${question.question}</div>
                `;
            } else {
                questionType.textContent = question.type.replace('_', ' ');
                questionText.textContent = question.question;
            }

            const isMultipleChoice = Array.isArray(question.choices) && question.choices.length > 0;

            if (isMultipleChoice) {
                choiceButtons.classList.remove('hidden');
                answerForm.classList.add('hidden');

                // Reuse existing buttons when possible to reduce DOM operations
                const existingButtons = choiceButtons.querySelectorAll('button');
                const neededButtons = question.choices.length;

                // Remove excess buttons
                for (let i = existingButtons.length - 1; i >= neededButtons; i--) {
                    existingButtons[i].remove();
                }

                // Update existing buttons or create new ones
                question.choices.forEach((choice, index) => {
                    let button = existingButtons[index];
                    if (!button) {
                        button = createChoiceButton(choice);
                        choiceButtons.appendChild(button);
                    } else {
                        button.textContent = choice;
                        button.disabled = pendingSubmission || !nextState.canAnswer;
                    }
                });
            } else {
                choiceButtons.classList.add('hidden');
                answerForm.classList.remove('hidden');
            }
        }

        countdown.textContent = nextState.canAnswer ? 'Answer now.' : 'Waiting for the other player...';

        if (!questionChanged && answerInput && !answerInput.disabled !== nextState.canAnswer) {
            answerInput.disabled = pendingSubmission || !nextState.canAnswer;
        }
        if (answerInput && questionChanged) {
            answerInput.disabled = pendingSubmission || !nextState.canAnswer;
            answerInput.value = nextState.currentQuestion.myAnswer?.answer_text || '';
            if (nextState.canAnswer) answerInput.focus();
        }

        if (nextState.currentQuestion.myAnswer) {
            setFeedback(
                nextState.currentQuestion.myAnswer.is_correct ? 'Answer locked in.' : 'Answer submitted. Waiting for the round to resolve.',
                nextState.currentQuestion.myAnswer.is_correct ? 'success' : 'neutral',
            );
        } else {
            setFeedback('', 'neutral');
        }
    };

    // ── Network ────────────────────────────────────────────────────────

    const loadState = async () => {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 5000); // 5s timeout
        
        try {
            const response = await fetch(stateUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            });
            clearTimeout(timeoutId);

            if (!response.ok) {
                throw new Error('Unable to load duel state.');
            }

            return response.json();
        } catch (error) {
            clearTimeout(timeoutId);
            if (error.name === 'AbortError') {
                throw new Error('State request timed out.');
            }
            throw error;
        }
    };

    const submitAnswer = async (answer) => {
        if (pendingSubmission || !state?.currentQuestion?.id) {
            return;
        }

        pendingSubmission = true;
        setFeedback('Submitting answer...', 'neutral');

        // Optimistic UI: Disable input immediately for better perceived performance
        if (answerInput) answerInput.disabled = true;
        if (submitBtn) submitBtn.disabled = true;

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 10000); // 10s timeout

        try {
            const response = await fetch(answerUrlTemplate.replace('__QUESTION__', String(state.currentQuestion.id)), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    answer,
                    response_ms: Date.now() - currentQuestionStartedAt,
                }),
                signal: controller.signal,
            });
            clearTimeout(timeoutId);

            const payload = await response.json();

            if (!response.ok || payload.result?.error) {
                setFeedback(payload.result?.error || 'Unable to submit answer.', 'error');
                playSound('incorrect');
                // Re-enable input on error so user can retry
                if (answerInput) answerInput.disabled = false;
                if (submitBtn) submitBtn.disabled = false;
                return;
            }

            if (payload.result.correct) {
                setFeedback(payload.result.damage > 0 ? `Correct. You dealt ${payload.result.damage} damage.` : 'Correct. Your answer is locked in.', 'success');
                showToast(payload.result.damage > 0 ? `Hit! ${payload.result.damage} damage dealt.` : 'Correct!', 'success');
                playSound('correct');
            } else {
                setFeedback('Incorrect. Waiting for the round to resolve.', 'error');
                showToast('Incorrect answer.', 'error');
                playSound('incorrect');
            }

            renderQuestion(payload.state);
        } catch (error) {
            clearTimeout(timeoutId);
            if (error.name === 'AbortError') {
                setFeedback('Request timed out. Please try again.', 'error');
            } else {
                setFeedback('Submission failed. Try again.', 'error');
            }
            playSound('incorrect');
            // Re-enable input on error
            if (answerInput) answerInput.disabled = false;
            if (submitBtn) submitBtn.disabled = false;
        } finally {
            pendingSubmission = false;
        }
    };

    answerForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const answer = answerInput.value.trim();

        if (!answer) {
            setFeedback('Enter an answer first.', 'error');
            return;
        }

        await submitAnswer(answer);
    });

    // ── Polling ────────────────────────────────────────────────────────

    const startPolling = () => {
        if (pollHandle) window.clearInterval(pollHandle);

        // Optimized: Use adaptive polling based on connection state
        // WebSocket connected: 1000ms, Disconnecting: 500ms for faster recovery
        const pollInterval = wsConnected ? 1000 : 500;

        pollHandle = window.setInterval(async () => {
            // Skip if a submission or another render is already in flight
            if (pendingSubmission || renderPending) return;

            try {
                renderPending = true;
                const nextState = await loadState();
                
                // Only render if state actually changed
                if (nextState && (!state || 
                    nextState.currentQuestion?.id !== state?.currentQuestion?.id ||
                    nextState.room?.playerOne?.hp !== state?.room?.playerOne?.hp ||
                    nextState.room?.playerTwo?.hp !== state?.room?.playerTwo?.hp)) {
                    debouncedRenderQuestion(nextState);
                }
            } catch (error) {
                // silently retry on next tick
            } finally {
                renderPending = false;
            }
        }, pollInterval);
    };

    const stopPolling = () => {
        if (pollHandle) {
            window.clearInterval(pollHandle);
            pollHandle = null;
        }
    };

    // ── Echo / Reverb ──────────────────────────────────────────────────

    const connectEcho = () => {
        if (!window.Echo) {
            wsConnected = false;
            startPolling();
            return;
        }

        // Prevent multiple connection attempts
        if (wsConnected) return;

        wsConnected = true;
        stopPolling();

        // Bind Pusher connection state changes only once — rebinding on every
        // reconnect stacks duplicate listeners and causes a memory leak
        const pusher = window.Echo.connector?.pusher;
        if (pusher && !pusherListenerBound) {
            pusherListenerBound = true;
            pusher.connection.bind('state_change', ({ current }) => {
                if (current === 'connected') {
                    handleReconnect();
                } else if (current === 'unavailable' || current === 'failed' || current === 'disconnected') {
                    wsConnected = false;
                    handleDisconnect();
                    // Restart polling with shorter interval when disconnected
                    startPolling();
                }
            });
        }

        window.Echo.join(`room.${roomCode}`)
            .here((members) => {
                setPresenceBadge(members.length);
            })
            .joining((member) => {
                setPresenceBadge(2);
                showToast(`${member.name || 'Opponent'} is online.`, 'success');
            })
            .leaving((member) => {
                setPresenceBadge(1);
                showToast(`${member.name || 'Opponent'} went offline.`, 'warning');
            })
            .listen('.room.updated', async (event) => {
                toastForReason(event.reason);

                if (event.reason === 'rematch') {
                    showToast('Rematch! Returning to room...', 'warning');
                    window.setTimeout(() => {
                        window.location.href = `/room/${roomCode}`;
                    }, 800);
                    return;
                }

                // Skip if a submission or poll render is already in flight
                if (pendingSubmission || renderPending) return;

                try {
                    renderPending = true;
                    const nextState = await loadState();
                    debouncedRenderQuestion(nextState);
                } catch (error) {
                    setFeedback('Sync lost. Falling back to polling.', 'error');
                    handleDisconnect();
                } finally {
                    renderPending = false;
                }
            })
            .error(() => {
                handleDisconnect();
            });
    };

    // ── Init ───────────────────────────────────────────────────────────

    // Pre-quiz countdown timer with requestAnimationFrame for smooth updates
    const startPreQuizCountdown = (onComplete) => {
        let seconds = 3;
        let lastUpdate = Date.now();
        countdown.textContent = `Starting in ${seconds}...`;
        // Play once at start — let the sound run its natural duration
        playSound('countdown');

        const updateCountdown = () => {
            const now = Date.now();
            const elapsed = now - lastUpdate;

            if (elapsed >= 1000) { // Update every second
                seconds--;
                lastUpdate = now;

                if (seconds > 0) {
                    countdown.textContent = `Starting in ${seconds}...`;
                    requestAnimationFrame(updateCountdown);
                } else {
                    countdown.textContent = 'Go!';
                    setTimeout(onComplete, 500);
                }
            } else {
                requestAnimationFrame(updateCountdown);
            }
        };

        requestAnimationFrame(updateCountdown);
    };

    // Initial load with countdown
    loadState()
        .then((nextState) => {
            startPreQuizCountdown(() => {
                renderQuestion(nextState);
                connectEcho();
            });
        })
        .catch(() => {
            setFeedback('Unable to load duel. Redirecting to results.', 'error');
            window.setTimeout(() => {
                window.location.href = resultsUrl;
            }, 1200);
        });
}
