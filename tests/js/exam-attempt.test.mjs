// Tests for resources/js/exam-attempt.js, run with `node --test tests/js/exam-attempt.test.mjs` (no dependency).
// The request function, the clock, timers and page listeners are fakes passed in as deps.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
    AUTOSAVE_URL,
    SUBMIT_URL,
    SAVE_DEBOUNCE_MS,
    createExamAttempt,
    hasContent,
} from '../../resources/js/exam-attempt.js'

const START = Date.UTC(2026, 11, 9, 2, 0, 0)

function fakeDeps({ deviceNow = START } = {}) {
    let now = deviceNow
    let nextId = 1
    const timers = new Map()
    const listeners = {}
    const requests = []
    const replies = []
    const navigations = []
    const cookies = {}

    const deps = {
        requests,
        navigations,
        cookies,
        listeners,
        now: () => now,
        setTimeout: (callback, ms) => {
            const id = nextId++
            timers.set(id, { at: now + ms, callback, every: null })
            return id
        },
        clearTimeout: (id) => timers.delete(id),
        setInterval: (callback, ms) => {
            const id = nextId++
            timers.set(id, { at: now + ms, callback, every: ms })
            return id
        },
        clearInterval: (id) => timers.delete(id),
        addEventListener: (target, type, listener) => {
            listeners[type] = listener
        },
        removeEventListener: (target, type) => {
            delete listeners[type]
        },
        isPageHidden: () => true,
        csrfToken: () => 'page-token',
        readCookie: (name) => cookies[name] ?? null,
        navigate: (url) => navigations.push(url),
        focusQuestion: () => {},
        /** Each request waits for a reply pushed with reply(); unanswered ones stay pending. */
        request: (url, options) => {
            const entry = { url, options, body: JSON.parse(options.body) }
            requests.push(entry)
            return new Promise((resolve, reject) => {
                entry.resolve = resolve
                entry.reject = reject
                const queued = replies.shift()
                if (queued) {
                    queued(entry)
                }
            })
        },
        /** Answers the next request (now if one is waiting, else when it is made). */
        reply(status, json = { status: 'success' }) {
            const respond = (entry) => entry.resolve({ status, ok: status >= 200 && status < 300, json: async () => json })
            const waiting = requests.find((entry) => !entry.answered)
            if (waiting) {
                waiting.answered = true
                respond(waiting)
            } else {
                replies.push((entry) => {
                    entry.answered = true
                    respond(entry)
                })
            }
        },
        failNetwork() {
            const waiting = requests.find((entry) => !entry.answered)
            waiting.answered = true
            waiting.reject(new TypeError('Failed to fetch'))
        },
        /** Moves the device clock and runs the timers that are due. */
        async advance(ms) {
            const end = now + ms
            for (;;) {
                const due = [...timers.entries()].filter(([, timer]) => timer.at <= end).sort((a, b) => a[1].at - b[1].at)[0]
                if (!due) {
                    break
                }
                const [id, timer] = due
                now = timer.at
                if (timer.every) {
                    timer.at += timer.every
                } else {
                    timers.delete(id)
                }
                timer.callback()
                await settle()
            }
            now = end
            await settle()
        },
    }

    return deps
}

const settle = () => new Promise((resolve) => setImmediate(resolve))

function makeAttempt(deps, config = {}) {
    const attempt = createExamAttempt({
        questions: [
            { id: 11, type: 'multiple_choice' },
            { id: 12, type: 'multiple_choice' },
            { id: 13, type: 'essay' },
        ],
        answers: {},
        exam_taker_id: 7,
        exam_taker_status: 'ongoing',
        student_id: 3,
        duration: 60,
        startAt: START,
        serverNow: START,
        ...config,
    }, deps)
    attempt.init()
    return attempt
}

function answer(attempt, index, value) {
    attempt.currentIndex = index
    attempt.currentAnswer.answer = value
    attempt.onAnswersChanged()
}

test('F-5: a change is saved after the debounce, with the existing route and payload shape', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps)

    answer(attempt, 0, 'B')
    assert.equal(attempt.saveState, 'saving')
    await deps.advance(SAVE_DEBOUNCE_MS - 1)
    assert.equal(deps.requests.length, 0)
    await deps.advance(1)

    assert.equal(deps.requests.length, 1)
    const [sent] = deps.requests
    assert.equal(sent.url, AUTOSAVE_URL)
    assert.equal(sent.options.method, 'POST')
    assert.deepEqual(sent.options.headers, {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': 'page-token',
    })
    assert.deepEqual(sent.body, {
        exam_taker_id: 7,
        student_id: 3,
        answers: [{ question_id: 11, answer: 'B', marked: false }],
    })
    assert.equal(sent.options.keepalive, undefined)
})

test('F-5: on pagehide everything unsaved is sent with keepalive', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps)

    answer(attempt, 2, 'Jawaban esai')
    deps.listeners.pagehide()

    assert.equal(deps.requests.length, 1)
    assert.equal(deps.requests[0].url, AUTOSAVE_URL)
    assert.equal(deps.requests[0].options.keepalive, true)
    assert.deepEqual(deps.requests[0].body.answers, [{ question_id: 13, answer: 'Jawaban esai', marked: false }])

    deps.reply(200)
    await settle()
    assert.deepEqual(attempt.isDirtyIndex, [])
    assert.equal(attempt.saveState, 'saved')
})

test('F-5: opening a question without answering it sends nothing', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps)

    attempt.goToQuestion(1)
    void attempt.currentAnswer
    attempt.onAnswersChanged()
    await deps.advance(SAVE_DEBOUNCE_MS * 2)

    assert.equal(deps.requests.length, 0)
    assert.equal(deps.listeners.pagehide(), null)
})

test('F-4: answers changed while a save is in flight are kept and sent next', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps)

    answer(attempt, 0, 'A')
    await deps.advance(SAVE_DEBOUNCE_MS)
    assert.equal(deps.requests.length, 1)

    // While the first request is in flight: a new question, and a new answer to the sent one.
    answer(attempt, 1, 'C')
    answer(attempt, 0, 'D')
    deps.reply(200)
    await settle()

    assert.deepEqual([...attempt.isDirtyIndex].sort(), [0, 1])
    assert.equal(attempt.saveState, 'saving')

    await deps.advance(SAVE_DEBOUNCE_MS)
    assert.equal(deps.requests.length, 2)
    assert.deepEqual(deps.requests[1].body.answers.map((a) => [a.question_id, a.answer]).sort(), [[11, 'D'], [12, 'C']])

    deps.reply(200)
    await settle()
    assert.deepEqual(attempt.isDirtyIndex, [])
    assert.equal(attempt.saveState, 'saved')
    assert.match(attempt.savedTime, /^\d\d\.\d\d$/)
})

test('F-3: a failed save shows error, keeps the answers and retries by itself', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps)

    answer(attempt, 0, 'A')
    await deps.advance(SAVE_DEBOUNCE_MS)
    deps.reply(500, { message: 'Server Error' })
    await settle()

    assert.equal(attempt.saveState, 'error')
    assert.equal(attempt.saveBadgeState, 'error')
    assert.deepEqual(attempt.isDirtyIndex, [0])
    assert.equal(attempt.answers[11].answer, 'A')

    await deps.advance(3000)
    assert.equal(deps.requests.length, 2)
    deps.failNetwork()
    await settle()
    assert.equal(attempt.saveState, 'error')

    const retried = attempt.retrySave()
    assert.equal(deps.requests.length, 3)
    deps.reply(200)
    assert.equal(await retried, true)
    assert.equal(attempt.saveState, 'saved')
    assert.deepEqual(attempt.isDirtyIndex, [])
})

for (const status of [419, 401]) {
    test(`F-3: HTTP ${status} says the session expired, keeps typed text, retries with the renewed cookie token`, async () => {
        const deps = fakeDeps()
        const attempt = makeAttempt(deps)

        answer(attempt, 2, 'Teks panjang yang sudah diketik')
        await deps.advance(SAVE_DEBOUNCE_MS)
        deps.reply(status, { message: 'expired' })
        await settle()

        assert.equal(attempt.saveState, 'expired')
        assert.equal(attempt.saveBadgeState, 'error')
        assert.equal(attempt.sessionExpired, true)
        assert.equal(attempt.answers[13].answer, 'Teks panjang yang sudah diketik')
        assert.deepEqual(attempt.isDirtyIndex, [2])

        // The student logs in again in another tab; the browser now holds a fresh XSRF-TOKEN cookie.
        deps.cookies['XSRF-TOKEN'] = 'fresh-cookie-token'
        const retried = attempt.retrySave()
        const headers = deps.requests[1].options.headers
        assert.equal(headers['X-XSRF-TOKEN'], 'fresh-cookie-token')
        assert.equal(headers['X-CSRF-TOKEN'], undefined)
        assert.deepEqual(deps.requests[1].body.answers, [{ question_id: 13, answer: 'Teks panjang yang sudah diketik', marked: false }])

        deps.reply(200)
        assert.equal(await retried, true)
        assert.equal(attempt.sessionExpired, false)
        assert.equal(attempt.saveState, 'saved')
    })
}

test('F-6: the countdown follows the server clock, not a wrong device clock', async () => {
    // Device clock is 2 hours behind; server says 10 minutes have passed of a 60 minute exam.
    const deps = fakeDeps({ deviceNow: START - (2 * 3600 * 1000) })
    const attempt = makeAttempt(deps, { serverNow: START + (10 * 60 * 1000) })

    assert.equal(attempt.timeleft, 50 * 60)
    await deps.advance(5000)
    assert.equal(attempt.timeleft, 50 * 60 - 5)
    assert.equal(`${attempt.remainingHours}:${attempt.remainingMinutes}:${attempt.remainingSeconds}`, '00:49:55')
})

test('F-7: at zero the page submits by itself, after saving the last answers', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps, { serverNow: START + (60 * 60 * 1000) - 2000, submitRedirectUrl: '/student/exams' })

    answer(attempt, 0, 'A')
    await deps.advance(1000)
    assert.equal(attempt.timeleft, 1)
    assert.equal(deps.requests.length, 0)

    await deps.advance(1000)
    assert.equal(attempt.timeleft, 0)
    assert.equal(attempt.submit_form, true)
    assert.equal(attempt.submit_type, 'submitting')
    assert.equal(deps.requests.length, 1)
    assert.equal(deps.requests[0].url, AUTOSAVE_URL)

    deps.reply(200)
    await settle()
    assert.equal(deps.requests.length, 2)
    const submitRequest = deps.requests[1]
    assert.equal(submitRequest.url, SUBMIT_URL)
    assert.equal(submitRequest.options.method, 'POST')
    assert.equal(submitRequest.options.headers['X-CSRF-TOKEN'], 'page-token')
    assert.deepEqual(submitRequest.body, { exam_taker_id: 7, student_id: 3, status: 'finished' })

    deps.reply(200)
    await settle()
    assert.equal(attempt.submit_type, 'success')

    await deps.advance(5000)
    assert.deepEqual(deps.navigations, ['/student/exams'])

    // It submits once only.
    await deps.advance(10000)
    assert.equal(deps.requests.length, 2)
})

test('F-7: a failed submit at zero leaves the failed state, and the button retries it', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps, { serverNow: START + (60 * 60 * 1000) - 1000 })

    await deps.advance(1000)
    assert.equal(deps.requests.length, 1)
    assert.equal(deps.requests[0].url, SUBMIT_URL)
    deps.reply(500, { message: 'Server Error' })
    await settle()

    assert.equal(attempt.submit_type, 'failed')
    assert.equal(attempt.submit_status, '')
    assert.equal(attempt.submit_form, true)

    // No second automatic submit; the failed state's button calls submit() again.
    await deps.advance(10000)
    assert.equal(deps.requests.length, 1)

    const retry = attempt.submit('/student/exams')
    deps.reply(200)
    await retry
    assert.equal(deps.requests.length, 2)
    assert.equal(attempt.submit_type, 'success')
})

for (const status of [419, 401]) {
    test(`F-7: HTTP ${status} on the submit marks the session expired while the save state stays saved`, async () => {
        const deps = fakeDeps()
        const attempt = makeAttempt(deps)

        const sending = attempt.submit('/student/exams')
        deps.reply(status, { message: 'expired' })
        await sending

        assert.equal(deps.requests[0].url, SUBMIT_URL)
        assert.equal(attempt.submit_type, 'failed')
        // The page shows the log-in alert on sessionExpired, not only on saveState 'expired'.
        assert.equal(attempt.sessionExpired, true)
        assert.equal(attempt.saveState, 'saved')
    })
}

test('F-7: a submit whose last save fails does not finish the exam', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps)

    answer(attempt, 0, 'A')
    const submitting = attempt.submit()
    assert.equal(attempt.submit_type, 'submitting')
    deps.reply(500)
    await submitting

    assert.equal(deps.requests.length, 1)
    assert.equal(deps.requests[0].url, AUTOSAVE_URL)
    assert.equal(attempt.submit_type, 'failed')
    assert.equal(attempt.answers[11].answer, 'A')
    assert.deepEqual(attempt.isDirtyIndex, [0])
})

test('F-7: no exam start time means no automatic submit', async () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps, { startAt: null })

    await deps.advance(3000)
    assert.equal(attempt.timeleft, 0)
    assert.equal(attempt.submit_type, '')
    assert.equal(deps.requests.length, 0)
})

test('F-9: an essay of only blank characters is not answered; the counter follows answers', () => {
    const deps = fakeDeps()
    const attempt = makeAttempt(deps)

    assert.equal(attempt.answeredCount, 0)
    answer(attempt, 2, ' \t\n\v\f\r ​﻿')
    assert.equal(attempt.isAnswered(13), false)
    assert.equal(attempt.answeredCount, 0)

    answer(attempt, 2, '  x  ')
    answer(attempt, 0, 'A')
    assert.equal(attempt.answeredCount, 2)
    assert.equal(attempt.unansweredCount, 1)

    assert.equal(hasContent(null), false)
    assert.equal(hasContent(''), false)
    assert.equal(hasContent(0), true)
    assert.equal(hasContent(' '), true, 'em space is not in the AnswerText list, so it counts as content (same as PHP)')
})

test('F-10: the module does not log to the console', async () => {
    const { readFile } = await import('node:fs/promises')
    const source = await readFile(new URL('../../resources/js/exam-attempt.js', import.meta.url), 'utf8')

    assert.doesNotMatch(source, /console\.log/)
})
