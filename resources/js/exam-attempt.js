/**
 * Exam attempt page behaviour (Alpine data "examAttempt", view resources/views/exam-attempt/main.blade.php).
 *
 * createExamAttempt(config, deps) builds the component. Everything that touches the browser (the
 * request function, the clock, timers, page listeners, cookies, navigation) comes in through deps,
 * so tests/js/exam-attempt.test.mjs runs the same object under plain `node --test` with fakes.
 *
 * Saving (F-3, F-4, F-5): a change is saved after a short debounce, again on pagehide (fetch with
 * keepalive), and retried with a growing delay when it fails. Only the questions whose answer did
 * not change while the request was in flight are marked clean. saveState says what the badge shows.
 * Time (F-6, F-7): the countdown runs on the server's clock (serverNow minus the device clock) and
 * submits by itself at zero; a failed submit leaves the submit button as the retry.
 */

export const AUTOSAVE_URL = '/student/exams/exam-attempt/autosave'
export const SUBMIT_URL = '/student/exams/exam-attempt/submit'
export const SAVE_DEBOUNCE_MS = 1500
export const RETRY_DELAYS_MS = [3000, 6000, 12000, 30000]

/**
 * An answer counts when it holds something other than blank characters, so an essay of only
 * spaces is unanswered (F-9). Same explicit list as App\Support\Exam\AnswerText (tab, LF, VT, FF,
 * CR, space, U+00A0, U+200B, U+FEFF); change both together. Non-strings count when filled.
 */
export function hasContent(answer) {
    if (answer === null || answer === undefined) {
        return false
    }

    return String(answer).replace(/[\t\n\v\f\r \u00A0\u200B\uFEFF]+/g, '') !== ''
}

/** What the server would store for one answer, to tell a real change from a re-render. */
function fingerprint(answer) {
    return JSON.stringify([answer?.answer == null ? null : String(answer.answer), answer?.marked === true])
}

function formatClockTime(epochMs) {
    const date = new Date(epochMs)

    return String(date.getHours()).padStart(2, '0') + '.' + String(date.getMinutes()).padStart(2, '0')
}

/** The browser's implementations of everything the component needs from outside. */
export function browserDeps() {
    return {
        request: (url, options) => window.fetch(url, options),
        now: () => Date.now(),
        setTimeout: (callback, ms) => window.setTimeout(callback, ms),
        clearTimeout: (handle) => window.clearTimeout(handle),
        setInterval: (callback, ms) => window.setInterval(callback, ms),
        clearInterval: (handle) => window.clearInterval(handle),
        addEventListener: (target, type, listener) => (target === 'document' ? document : window).addEventListener(type, listener),
        removeEventListener: (target, type, listener) => (target === 'document' ? document : window).removeEventListener(type, listener),
        isPageHidden: () => document.visibilityState === 'hidden',
        csrfToken: () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
        readCookie: (name) => {
            const entry = document.cookie.split('; ').find((part) => part.startsWith(name + '='))

            return entry ? decodeURIComponent(entry.slice(name.length + 1)) : null
        },
        navigate: (url) => {
            window.location.href = url
        },
        focusQuestion: () => document.getElementById('soal')?.focus(),
    }
}

export function createExamAttempt({
    questions = [],
    answers = {},
    exam_taker_id = null,
    exam_taker_status = '',
    student_id = null,
    duration = 0,
    startAt = null,
    serverNow = null,
    submitRedirectUrl = null,
} = {}, deps = browserDeps()) {
    // Kept out of the returned object so Alpine does not wrap them in its reactive proxy.
    const revisions = {}
    const seenFingerprints = {}
    let inFlight = null
    let debounceTimer = null
    let retryTimer = null
    let retryCount = 0
    let useCookieToken = false
    let autoSubmitStarted = false
    const listeners = []

    const answersOf = (component, index) => component.answers[component.questions[index]?.id]

    return {
        questions,
        answers,
        exam_taker_id,
        exam_taker_status,
        student_id,
        csrfToken: deps.csrfToken(),
        submitRedirectUrl,

        // Timer state
        duration: Number(duration) || 0,
        startAt,
        // Server clock minus device clock in ms, so the countdown does not follow a wrong device clock (F-6).
        clockOffset: Number.isFinite(Number(serverNow)) && serverNow !== null ? Number(serverNow) - deps.now() : 0,
        timeleft: 0,
        timerPoll: null,

        // Question and answer state
        currentIndex: 0,
        questionViewer: null,
        isDirtyIndex: [],
        showQuestionList: true,

        // Save state (F-3): saved | saving | error | expired
        saveState: 'saved',
        savedTime: null,
        sessionExpired: false,

        // Submitting state
        submit_form: false,
        submit_type: '',
        submit_status: '',
        redirect_time: 5,
        redirectPoll: null,

        init() {
            if (this.exam_taker_status == 'finished') {
                this.submit_type = 'success'
            }

            this.questions.forEach((question) => {
                seenFingerprints[question.id] = fingerprint(this.answers[question.id])
            })

            if (typeof this.$watch === 'function') {
                this.$watch('answers', () => this.onAnswersChanged())
            }

            const onLeave = () => this.saveOnLeave()
            const onVisibility = () => {
                if (deps.isPageHidden()) {
                    this.saveOnLeave()
                }
            }
            deps.addEventListener('window', 'pagehide', onLeave)
            deps.addEventListener('document', 'visibilitychange', onVisibility)
            listeners.push(['window', 'pagehide', onLeave], ['document', 'visibilitychange', onVisibility])

            this.tick()

            if (!autoSubmitStarted) {
                this.timerPoll = deps.setInterval(() => this.tick(), 1000)
            }
        },

        destroy() {
            deps.clearTimeout(debounceTimer)
            deps.clearTimeout(retryTimer)

            if (this.timerPoll) {
                deps.clearInterval(this.timerPoll)
            }

            if (this.redirectPoll) {
                deps.clearInterval(this.redirectPoll)
            }

            listeners.splice(0).forEach(([target, type, listener]) => deps.removeEventListener(target, type, listener))
        },

        initQuestionViewer(element) {
            if (this.questionViewer) {
                return
            }

            if (typeof window.Quill === 'undefined' || typeof window.katex === 'undefined') {
                setTimeout(() => this.initQuestionViewer(element), 50)
                return
            }

            this.questionViewer = new window.Quill(element, {
                theme: 'snow',
                readOnly: true,
                modules: {
                    toolbar: false,
                },
            })

            this.questionViewer.disable()
            this.renderCurrentQuestion()
        },

        renderCurrentQuestion() {
            if (!this.questionViewer) {
                return
            }

            if (!this.currentQuestion) {
                this.questionViewer.setText('')
                return
            }

            if (this.currentQuestion.is_rich_text && this.currentQuestion.question_delta?.ops) {
                this.questionViewer.setContents(this.currentQuestion.question_delta)
                return
            }

            this.questionViewer.setText('')
            this.questionViewer.root.innerHTML = this.currentQuestion.question ?? ''
        },

        get currentQuestion() {
            return this.questions[this.currentIndex] ?? null
        },

        get currentAnswer() {
            if (!this.currentQuestion) {
                return null
            }

            if (!this.answers[this.currentQuestion.id]) {
                this.answers[this.currentQuestion.id] = {
                    question_id: this.currentQuestion.id,
                    answer: null,
                    marked: false,
                }
            }

            return this.answers[this.currentQuestion.id]
        },

        nextQuestion() {
            if (this.currentIndex < this.questions.length - 1) {
                this.currentIndex += 1
            }
        },

        prevQuestion() {
            if (this.currentIndex > 0) {
                this.currentIndex -= 1
            }
        },

        goToQuestion(index) {
            if (index < 0 || index >= this.questions.length) {
                return
            }

            this.currentIndex = index

            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => deps.focusQuestion())
            }
        },

        isAnswered(questionId) {
            return hasContent(this.answers[questionId]?.answer)
        },

        isFlagged(questionId) {
            return this.answers[questionId]?.marked === true
        },

        get answeredCount() {
            return this.questions.filter((question) => this.isAnswered(question.id)).length
        },

        get unansweredCount() {
            return this.questions.length - this.answeredCount
        },

        get flaggedCount() {
            return this.questions.filter((question) => this.isFlagged(question.id)).length
        },

        markQuestion() {
            if (!this.currentAnswer) {
                return
            }

            this.currentAnswer.marked = !this.currentAnswer.marked
        },

        toggleQuestionList() {
            this.showQuestionList = !this.showQuestionList
        },

        // Time (F-6, F-7)

        get hasDeadline() {
            return Boolean(this.startAt) && this.duration > 0 && !Number.isNaN(new Date(this.startAt).getTime())
        },

        getRemainingSeconds() {
            if (this.submit_status == 'submitting') {
                return this.timeleft
            }

            if (!this.hasDeadline) {
                return 0
            }

            const elapsedSeconds = Math.floor((deps.now() + this.clockOffset - new Date(this.startAt).getTime()) / 1000)

            return Math.max((this.duration * 60) - elapsedSeconds, 0)
        },

        tick() {
            this.timeleft = this.getRemainingSeconds()

            if (this.timeleft > 0 || !this.hasDeadline || autoSubmitStarted || this.submit_type === 'success') {
                return
            }

            autoSubmitStarted = true

            if (this.timerPoll) {
                deps.clearInterval(this.timerPoll)
                this.timerPoll = null
            }

            this.submit_form = true
            this.submit_type = 'times_up'
            this.submit(this.submitRedirectUrl)
        },

        get remainingHours() {
            return String(Math.floor(this.timeleft / 3600)).padStart(2, '0')
        },

        get remainingMinutes() {
            return String(Math.floor((this.timeleft % 3600) / 60)).padStart(2, '0')
        },

        get remainingSeconds() {
            return String(this.timeleft % 60).padStart(2, '0')
        },

        // Saving (F-3, F-4, F-5)

        /** The badge only knows saved, saving and error; an expired session shows as error. */
        get saveBadgeState() {
            return this.saveState === 'expired' ? 'error' : this.saveState
        },

        /** Marks every question whose answer really changed as dirty and schedules a save. */
        onAnswersChanged() {
            let changed = false

            this.questions.forEach((question, index) => {
                const current = fingerprint(this.answers[question.id])

                if (current === seenFingerprints[question.id]) {
                    return
                }

                seenFingerprints[question.id] = current
                revisions[index] = (revisions[index] ?? 0) + 1
                changed = true

                if (!this.isDirtyIndex.includes(index)) {
                    this.isDirtyIndex.push(index)
                }
            })

            if (changed) {
                this.scheduleSave()
            }
        },

        scheduleSave(delay = SAVE_DEBOUNCE_MS) {
            if (this.submit_type === 'success' || this.submit_status === 'submitting') {
                return
            }

            if (this.saveState !== 'error' && this.saveState !== 'expired') {
                this.saveState = 'saving'
            }

            deps.clearTimeout(debounceTimer)
            debounceTimer = deps.setTimeout(() => {
                debounceTimer = null
                this.autoSave()
            }, delay)
        },

        requestHeaders() {
            const headers = {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
            }

            // After a 419 the page token is stale; a login in another tab renews the XSRF-TOKEN cookie.
            const cookieToken = useCookieToken ? deps.readCookie('XSRF-TOKEN') : null

            if (cookieToken) {
                delete headers['X-CSRF-TOKEN']
                headers['X-XSRF-TOKEN'] = cookieToken
            }

            return headers
        },

        /** The unsaved answers with the revision each was sent at. */
        pendingSave() {
            const sent = {}
            const changedAnswers = []

            this.isDirtyIndex.forEach((index) => {
                const answer = answersOf(this, index)

                if (!answer) {
                    return
                }

                sent[index] = revisions[index] ?? 0
                changedAnswers.push({
                    ...answer,
                    answer: answer.answer == null ? null : String(answer.answer),
                })
            })

            return { sent, changedAnswers }
        },

        /** Clears only what was sent and has not changed since (F-4). */
        markSent(sent) {
            this.isDirtyIndex = this.isDirtyIndex.filter((index) => !(index in sent) || revisions[index] !== sent[index])
        },

        async postAnswers(changedAnswers, { keepalive = false } = {}) {
            const options = {
                method: 'POST',
                headers: this.requestHeaders(),
                body: JSON.stringify({
                    exam_taker_id: this.exam_taker_id,
                    student_id: this.student_id,
                    answers: changedAnswers,
                }),
            }

            if (keepalive) {
                options.keepalive = true
            }

            try {
                const response = await deps.request(AUTOSAVE_URL, options)

                if (response.status === 419 || response.status === 401) {
                    return 'expired'
                }

                if (!response.ok) {
                    return 'error'
                }

                const result = await response.json()

                return result?.status === 'success' ? 'saved' : 'error'
            } catch {
                return 'error'
            }
        },

        /** Sends the unsaved answers. Resolves true when the request saved them. */
        autoSave() {
            if (inFlight) {
                return inFlight
            }

            if (this.isDirtyIndex.length === 0) {
                return Promise.resolve(true)
            }

            const { sent, changedAnswers } = this.pendingSave()

            if (changedAnswers.length === 0) {
                this.isDirtyIndex = []
                return Promise.resolve(true)
            }

            deps.clearTimeout(debounceTimer)
            deps.clearTimeout(retryTimer)
            debounceTimer = null
            retryTimer = null
            this.saveState = 'saving'

            inFlight = this.postAnswers(changedAnswers).then((outcome) => {
                inFlight = null
                this.applySaveOutcome(outcome, sent)

                return outcome === 'saved'
            })

            return inFlight
        },

        applySaveOutcome(outcome, sent) {
            if (outcome === 'saved') {
                this.markSent(sent)
                retryCount = 0
                this.sessionExpired = false

                if (this.isDirtyIndex.length > 0) {
                    this.scheduleSave()
                } else {
                    this.saveState = 'saved'
                    this.savedTime = formatClockTime(deps.now() + this.clockOffset)
                }

                return
            }

            if (outcome === 'expired') {
                useCookieToken = true
                this.sessionExpired = true
            }

            this.saveState = outcome

            if (this.submit_status !== 'submitting') {
                const delay = RETRY_DELAYS_MS[Math.min(retryCount, RETRY_DELAYS_MS.length - 1)]
                retryCount += 1
                deps.clearTimeout(retryTimer)
                retryTimer = deps.setTimeout(() => {
                    retryTimer = null
                    this.autoSave()
                }, delay)
            }
        },

        /** The badge's retry button: try again now. */
        retrySave() {
            retryCount = 0

            return this.autoSave()
        },

        /** Waits for a save in flight, then sends what is still unsaved. True when nothing is left. */
        async flushSave() {
            for (let round = 0; round < 5; round += 1) {
                if (inFlight) {
                    await inFlight
                    continue
                }

                if (this.isDirtyIndex.length === 0) {
                    return true
                }

                if (!(await this.autoSave())) {
                    return false
                }
            }

            return this.isDirtyIndex.length === 0
        },

        /** pagehide (and the tab going to the background): send everything unsaved with keepalive (F-5). */
        saveOnLeave() {
            if (this.isDirtyIndex.length === 0 || this.submit_type === 'success') {
                return null
            }

            const { sent, changedAnswers } = this.pendingSave()

            if (changedAnswers.length === 0) {
                return null
            }

            return this.postAnswers(changedAnswers, { keepalive: true }).then((outcome) => {
                if (outcome === 'saved') {
                    this.applySaveOutcome(outcome, sent)
                }
            })
        },

        // Submitting (F-7)

        async submit(redirectUrl = null) {
            if (this.submit_status == 'submitting' || this.submit_type === 'success') {
                return
            }

            this.submit_type = 'submitting'
            this.submit_status = 'submitting'
            this.redirect_time = 5

            // The last answers must be on the server first; otherwise the submit is a retry, not a loss.
            const saved = await this.flushSave()

            if (!saved) {
                this.submitFailed()
                return
            }

            try {
                const response = await deps.request(SUBMIT_URL, {
                    method: 'POST',
                    headers: this.requestHeaders(),
                    body: JSON.stringify({
                        exam_taker_id: this.exam_taker_id,
                        student_id: this.student_id,
                        status: 'finished',
                    }),
                })

                if (response.status === 419 || response.status === 401) {
                    useCookieToken = true
                    this.sessionExpired = true
                    this.submitFailed()
                    return
                }

                const result = response.ok ? await response.json() : null

                if (result?.status !== 'success') {
                    this.submitFailed()
                    return
                }
            } catch {
                this.submitFailed()
                return
            }

            this.submit_type = 'success'
            this.submit_status = ''
            this.submit_form = true

            if (this.timerPoll) {
                deps.clearInterval(this.timerPoll)
                this.timerPoll = null
            }

            if (redirectUrl) {
                if (this.redirectPoll) {
                    deps.clearInterval(this.redirectPoll)
                }

                this.redirectPoll = deps.setInterval(() => {
                    this.redirect_time -= 1

                    if (this.redirect_time <= 0) {
                        deps.clearInterval(this.redirectPoll)
                        this.redirectPoll = null
                        deps.navigate(redirectUrl)
                    }
                }, 1000)
            }
        },

        /** The dialog shows the failed state; its button calls submit() again. */
        submitFailed() {
            this.submit_type = 'failed'
            this.submit_status = ''
            this.submit_form = true

            if (this.isDirtyIndex.length > 0) {
                this.scheduleSave(0)
            }
        },
    }
}

function registerExamAttempt() {
    window.Alpine.data('examAttempt', (config = {}) => createExamAttempt(config, browserDeps()))
}

if (typeof window !== 'undefined') {
    if (window.Alpine) {
        registerExamAttempt()
    } else {
        document.addEventListener('alpine:init', registerExamAttempt)
    }
}
