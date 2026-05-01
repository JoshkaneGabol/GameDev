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
    // Prevents WS event + poll tick from both calling renderQuestion simultaneously
    let renderPending = false;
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
        damage: '/sounds/incorrect.mp3', // Reuse incorrect sound for damage
        time_warning: '/sounds/countdown.mp3', // Reuse countdown for time warning
    };
    const sounds = {};
    for (const [key, path] of Object.entries(soundPaths)) {
        const audio = new Audio(path);
        audio.preload = 'auto';
        sounds[key] = audio;
    }

    // Unlock audio on first user interaction (required by browser autoplay policy)
    let audioUnlocked = false;
    const unlockAudio = () => {
        if (audioUnlocked) return;
        audioUnlocked = true;
        Object.values(sounds).forEach((audio) => {
            audio.volume = 0;
            audio.play().then(() => {
                audio.pause();
                audio.currentTime = 0;
                audio.volume = 1;
            }).catch(() => {});
        });
        document.removeEventListener('click', unlockAudio);
        document.removeEventListener('keydown', unlockAudio);
        document.removeEventListener('touchstart', unlockAudio);
    };
    document.addEventListener('click', unlockAudio);
    document.addEventListener('keydown', unlockAudio);
    document.addEventListener('touchstart', unlockAudio);

    // Play a sound by name; resets if already playing to prevent overlap
    const playSound = (name) => {
        if (!window.soundEnabled) return;
        const audio = sounds[name];
        if (!audio) return;
        if (!audio.paused) {
            audio.pause();
            audio.currentTime = 0;
        }
        audio.currentTime = 0;
        audio.play().catch(() => {});
    };


    const setPresenceBadge = (count) => {
        // Skip DOM write if count hasn't changed
        if (!presenceBadge || count === lastPresenceCount) return;
        lastPresenceCount = count;

        if (count > 1) {
            presenceBadge.textContent = 'Opponent online';
            presenceBadge.className = 'rounded-full border border-emerald-400/30 bg-emerald-400/10 px-3 py-1 text-emerald-200';
            return;
        }

        presenceBadge.textContent = 'Opponent offline';
        presenceBadge.className = 'rounded-full border border-white/10 bg-white/5 px-3 py-1 text-stone-300';
    };

    const setFeedback = (message, tone = 'neutral') => {
        // Skip style recalc if nothing actually changed
        if (message === lastFeedbackMessage && tone === lastFeedbackTone) return;
        lastFeedbackMessage = message;
        lastFeedbackTone = tone;

        feedback.textContent = message || '';
        feedback.className = 'mt-4 text-center font-semibold';

        if (tone === 'success') {
            feedback.classList.add('text-emerald-300');
        } else if (tone === 'error') {
            feedback.classList.add('text-red-300');
        } else {
            feedback.classList.add('text-stone-300');
        }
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

    const renderBars = (room) => {
        // Only write to the DOM when values actually change — avoids layout thrash on every poll tick
        if (room.playerOne.hp !== lastHp1) {
            lastHp1 = room.playerOne.hp;
            hp1.textContent = room.playerOne.hp;
            hpBar1.style.width = `${room.playerOne.hp}%`;
        }
        if (room.playerTwo.hp !== lastHp2) {
            lastHp2 = room.playerTwo.hp;
            hp2.textContent = room.playerTwo.hp;
            hpBar2.style.width = `${room.playerTwo.hp}%`;
        }
    };

    const createChoiceButton = (choice) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rounded-2xl border border-white/10 bg-black/20 px-4 py-3 text-left hover:bg-white/10';
        button.textContent = choice;
        button.disabled = pendingSubmission || !state?.canAnswer;
        button.addEventListener('click', () => submitAnswer(choice));

        return button;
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
            questionBox.innerHTML = `
                <div class="text-xs uppercase tracking-[0.25em] text-stone-400">${question.type.replace('_', ' ')}</div>
                <div class="mt-3 text-2xl font-bold">${question.question}</div>
            `;

            const isMultipleChoice = Array.isArray(question.choices) && question.choices.length > 0;
            // replaceChildren() is faster than innerHTML='' — avoids full serialization pass
            choiceButtons.replaceChildren();

            if (isMultipleChoice) {
                choiceButtons.classList.remove('hidden');
                answerForm.classList.add('hidden');
                const fragment = document.createDocumentFragment();
                question.choices.forEach((choice) => fragment.appendChild(createChoiceButton(choice)));
                // Batch-append all buttons in one DOM operation
                choiceButtons.appendChild(fragment);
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
        const response = await fetch(stateUrl, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error('Unable to load duel state.');
        }

        return response.json();
    };

    const submitAnswer = async (answer) => {
        if (pendingSubmission || !state?.currentQuestion?.id) {
            return;
        }

        pendingSubmission = true;
        setFeedback('Submitting answer...', 'neutral');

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
            });

            const payload = await response.json();

            if (!response.ok || payload.result?.error) {
                setFeedback(payload.result?.error || 'Unable to submit answer.', 'error');
                playSound('incorrect');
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
            setFeedback('Submission failed. Try again.', 'error');
            playSound('incorrect');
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

        pollHandle = window.setInterval(async () => {
            // Skip if a submission or another render is already in flight
            if (pendingSubmission || renderPending) return;

            try {
                renderPending = true;
                const nextState = await loadState();
                renderQuestion(nextState);
            } catch (error) {
                // silently retry on next tick
            } finally {
                renderPending = false;
            }
        }, 2000);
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

        wsConnected = true;
        stopPolling();
        // No sync badge

        // Bind Pusher connection state changes only once — rebinding on every
        // reconnect stacks duplicate listeners and causes a memory leak
        const pusher = window.Echo.connector?.pusher;
        if (pusher && !pusherListenerBound) {
            pusherListenerBound = true;
            pusher.connection.bind('state_change', ({ current }) => {
                if (current === 'connected') {
                    handleReconnect();
                } else if (current === 'unavailable' || current === 'failed' || current === 'disconnected') {
                    handleDisconnect();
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
                    renderQuestion(nextState);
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

    // Pre-quiz countdown timer
    const startPreQuizCountdown = (onComplete) => {
        let seconds = 3;
        countdown.textContent = `Starting in ${seconds}...`;
        // Play once at start — let the sound run its natural duration
        playSound('countdown');
        const interval = setInterval(() => {
            seconds--;
            if (seconds > 0) {
                countdown.textContent = `Starting in ${seconds}...`;
            } else {
                clearInterval(interval);
                countdown.textContent = 'Go!';
                setTimeout(onComplete, 500);
            }
        }, 1000);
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
