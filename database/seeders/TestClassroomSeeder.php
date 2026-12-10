<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamTaker;
use App\Models\Option;
use App\Models\Question;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teaching;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One test classroom (7.9) with Siswa 1 to 10, one IPA teacher and three exams: graded
 * (finished), running (ongoing) and paused (on_hold). Every exam has 5 multiple-choice and
 * 3 essay questions with a total weight of 100.
 *
 * Logins, all with the password "password": teacher NIP 198001010001, students NIS 2024001
 * to 2024010. Run it alone: php artisan db:seed --class=TestClassroomSeeder
 * It stops without changes when classroom 7.9 already exists.
 */
class TestClassroomSeeder extends Seeder
{
    private const CLASSROOM_NAME = '7.9';

    private const TEACHER_NIP = '198001010001';

    private const MULTIPLE_CHOICE_WEIGHT = 8;

    private const ESSAY_WEIGHT = 20;

    private const DURATION_MINUTES = 120;

    /**
     * Share of the weight an essay earns in the graded exam, picked per student and question.
     *
     * @var array<int, float>
     */
    private const ESSAY_SCORE_SHARES = [1.0, 0.85, 0.7, 0.5, 0.9];

    public function run(): void
    {
        if (Classroom::where('name', self::CLASSROOM_NAME)->exists()) {
            $this->command?->warn('Classroom '.self::CLASSROOM_NAME.' already exists, nothing seeded.');

            return;
        }

        DB::transaction(function (): void {
            $teacher = $this->createTeacher();

            $classroom = Classroom::create([
                'name' => self::CLASSROOM_NAME,
                'grade' => '7',
                'capacity' => 32,
                'homeroom_teacher_id' => $teacher->id,
            ]);

            $students = $this->createStudents($classroom);

            $course = Course::firstOrCreate(['name' => 'IPA']);

            $teaching = Teaching::forceCreate([
                'course_id' => $course->id,
                'teacher_id' => $teacher->id,
                'classroom_id' => $classroom->id,
            ]);

            foreach ($this->examDefinitions() as $definition) {
                $this->createExam($definition, $teacher, $course, $teaching, $students);
            }
        });

        $this->command?->info('Classroom '.self::CLASSROOM_NAME.': 10 students, 3 exams (graded, running, paused).');
        $this->command?->info('Teacher login: NIP '.self::TEACHER_NIP.'. Student login: NIS 2024001 to 2024010. Password: password');
    }

    private function createTeacher(): Teacher
    {
        $user = User::create([
            'name' => 'Guru IPA Uji',
            'email' => 'guru.ipa@demo.test',
            'password' => Hash::make('password'),
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'nip' => self::TEACHER_NIP,
            'name' => $user->name,
            'gender' => 'Perempuan',
            'born_date' => '1980-01-01',
            'address' => 'Jl. Uji No. 1',
        ]);
    }

    /**
     * @return array<int, Student> Keyed 1 to 10, the number in "Siswa 1" to "Siswa 10".
     */
    private function createStudents(Classroom $classroom): array
    {
        $students = [];

        foreach (range(1, 10) as $number) {
            $user = User::create([
                'name' => 'Siswa '.$number,
                'email' => 'siswa'.$number.'@demo.test',
                'password' => Hash::make('password'),
            ]);

            $students[$number] = Student::create([
                'user_id' => $user->id,
                'classroom_id' => $classroom->id,
                'name' => $user->name,
                'nis' => '2024'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'gender' => $number % 2 === 0 ? 'Perempuan' : 'Laki-Laki',
                'born_date' => Carbon::create(2012, $number, 10)->toDateString(),
                'address' => 'Jl. Uji No. '.$number,
            ]);
        }

        return $students;
    }

    /**
     * @param  array{title: string, state: string, multiple_choice: array<int, array{0: string, 1: array<int, string>, 2: int}>, essay: array<int, array{0: string, 1: string}>}  $definition
     * @param  array<int, Student>  $students
     */
    private function createExam(array $definition, Teacher $teacher, Course $course, Teaching $teaching, array $students): void
    {
        $exam = Exam::create([
            'title' => $definition['title'],
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
        ]);

        $questions = $this->createQuestions($exam, $teacher, $definition);

        [$status, $startAt] = match ($definition['state']) {
            'graded' => ['finished', now()->subDays(2)->startOfHour()],
            'running' => ['ongoing', now()->subMinutes(30)],
            'paused' => ['on_hold', now()->subMinutes(45)],
        };

        $assignment = ExamAssignment::create([
            'exam_id' => $exam->id,
            'teaching_id' => $teaching->id,
            'start_at' => $startAt,
            'end_at' => $startAt->copy()->addMinutes(self::DURATION_MINUTES),
            'duration' => self::DURATION_MINUTES,
            'status' => $status,
            'published' => true,
        ]);

        match ($definition['state']) {
            'graded' => $this->takeGradedExam($assignment, $questions, $students),
            'running' => $this->takeRunningExam($assignment, $questions, $students),
            'paused' => $this->takePausedExam($assignment, $questions, $students),
        };
    }

    /**
     * @param  array{multiple_choice: array<int, array{0: string, 1: array<int, string>, 2: int}>, essay: array<int, array{0: string, 1: string}>}  $definition
     * @return array<int, Question> In exam order: the multiple-choice questions, then the essays.
     */
    private function createQuestions(Exam $exam, Teacher $teacher, array $definition): array
    {
        $questions = [];

        foreach ($definition['multiple_choice'] as [$text, $options, $correctLabel]) {
            $question = Question::create([
                'exam_id' => $exam->id,
                'teacher_id' => $teacher->id,
                'question' => $text,
                'type' => 'multiple_choice',
                'weight' => self::MULTIPLE_CHOICE_WEIGHT,
                'ref_answer' => (string) $correctLabel,
            ]);

            foreach ($options as $position => $optionText) {
                Option::create([
                    'question_id' => $question->id,
                    'label' => $position + 1,
                    'option' => $optionText,
                ]);
            }

            $questions[] = $question;
        }

        foreach ($definition['essay'] as [$text, $referenceAnswer]) {
            $questions[] = Question::create([
                'exam_id' => $exam->id,
                'teacher_id' => $teacher->id,
                'question' => $text,
                'type' => 'essay',
                'weight' => self::ESSAY_WEIGHT,
                'ref_answer' => $referenceAnswer,
            ]);
        }

        return $questions;
    }

    /**
     * Graded: all ten students finished, every answer scored, one grade each.
     *
     * @param  array<int, Question>  $questions
     * @param  array<int, Student>  $students
     */
    private function takeGradedExam(ExamAssignment $assignment, array $questions, array $students): void
    {
        foreach ($students as $number => $student) {
            $startAt = $assignment->start_at->copy()->addMinutes($number * 2);
            $minutesUsed = 35 + $number * 2;

            $taker = ExamTaker::create([
                'exam_assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'start_at' => $startAt,
                'finished_at' => $startAt->copy()->addMinutes($minutesUsed),
                'last_active_at' => $startAt->copy()->addMinutes($minutesUsed),
                'duration_used' => $minutesUsed,
                'status' => 'finished',
            ]);

            $examScore = 0.0;

            foreach ($questions as $index => $question) {
                $score = $this->scoreFor($question, $number, $index);
                $examScore += $score;

                Answer::create([
                    'exam_taker_id' => $taker->id,
                    'question_id' => $question->id,
                    'answer' => $this->answerFor($question, $number, $index),
                    'score' => $score,
                ]);
            }

            DB::table('grades')->insert([
                'exam_taker_id' => $taker->id,
                'exam_score' => $examScore,
                'feedback' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Running: Siswa 1 to 4 are mid-exam, Siswa 5 and 6 have handed in (not graded yet),
     * Siswa 7 to 10 have not started, so you can log in as one of them and take the exam.
     *
     * @param  array<int, Question>  $questions
     * @param  array<int, Student>  $students
     */
    private function takeRunningExam(ExamAssignment $assignment, array $questions, array $students): void
    {
        foreach ([1, 2, 3, 4] as $number) {
            $this->createAttempt($assignment, $students[$number], $questions, $number, 'ongoing', 2 + $number, $number);
        }

        foreach ([5, 6] as $number) {
            $this->createAttempt($assignment, $students[$number], $questions, $number, 'finished', count($questions), $number);
        }
    }

    /**
     * Paused: Siswa 1 to 5 were mid-exam when it was put on hold, Siswa 6 to 10 have not started.
     *
     * @param  array<int, Question>  $questions
     * @param  array<int, Student>  $students
     */
    private function takePausedExam(ExamAssignment $assignment, array $questions, array $students): void
    {
        foreach ([1, 2, 3, 4, 5] as $number) {
            $this->createAttempt($assignment, $students[$number], $questions, $number, 'on_hold', 1 + $number, $number);
        }
    }

    /**
     * @param  array<int, Question>  $questions
     */
    private function createAttempt(ExamAssignment $assignment, Student $student, array $questions, int $number, string $status, int $answeredCount, int $minutesAfterStart): void
    {
        $startAt = $assignment->start_at->copy()->addMinutes($minutesAfterStart);
        $isFinished = $status === 'finished';

        $taker = ExamTaker::create([
            'exam_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'start_at' => $startAt,
            'finished_at' => $isFinished ? $startAt->copy()->addMinutes(25 + $number) : null,
            'last_active_at' => $isFinished ? $startAt->copy()->addMinutes(25 + $number) : $startAt->copy()->addMinutes(10 + $number),
            'duration_used' => $isFinished ? 25 + $number : 10 + $number,
            'status' => $status,
        ]);

        foreach (array_slice($questions, 0, $answeredCount, true) as $index => $question) {
            Answer::create([
                'exam_taker_id' => $taker->id,
                'question_id' => $question->id,
                'answer' => $this->answerFor($question, $number, $index),
            ]);
        }
    }

    /**
     * A multiple-choice answer is the option label ("1" to "4"), as the app stores it. Siswa
     * and question numbers decide which answers are right, so every run gives the same data.
     */
    private function answerFor(Question $question, int $studentNumber, int $questionIndex): string
    {
        if ($question->type === 'multiple_choice') {
            return (string) ($this->isCorrect($question, $studentNumber, $questionIndex)
                ? $question->ref_answer
                : ((int) $question->ref_answer % 4) + 1);
        }

        return Str::words($question->ref_answer, 6 + $studentNumber * 2, '.');
    }

    private function scoreFor(Question $question, int $studentNumber, int $questionIndex): float
    {
        if ($question->type === 'multiple_choice') {
            return $this->isCorrect($question, $studentNumber, $questionIndex) ? (float) $question->weight : 0.0;
        }

        return round($question->weight * self::ESSAY_SCORE_SHARES[($studentNumber + $questionIndex) % 5], 1);
    }

    private function isCorrect(Question $question, int $studentNumber, int $questionIndex): bool
    {
        return ($studentNumber + $questionIndex) % 4 !== 0;
    }

    /**
     * Multiple-choice entries are [question, four options, number of the correct option].
     * Essay entries are [question, reference answer].
     *
     * @return array<int, array{title: string, state: string, multiple_choice: array<int, array{0: string, 1: array<int, string>, 2: int}>, essay: array<int, array{0: string, 1: string}>}>
     */
    private function examDefinitions(): array
    {
        return [
            [
                'title' => 'Ulangan Harian 1: Besaran dan Satuan',
                'state' => 'graded',
                'multiple_choice' => [
                    ['Satuan massa dalam Sistem Internasional (SI) adalah ...', ['gram', 'kilogram', 'miligram', 'ton'], 2],
                    ['Alat yang tepat untuk mengukur panjang meja adalah ...', ['jangka sorong', 'mikrometer sekrup', 'meteran', 'neraca'], 3],
                    ['Besaran pokok yang satuannya sekon adalah ...', ['massa', 'waktu', 'suhu', 'panjang'], 2],
                    ['Volume balok dengan panjang 5 cm, lebar 4 cm, dan tinggi 3 cm adalah ...', ['12 cm³', '47 cm³', '60 cm³', '120 cm³'], 3],
                    ['Berikut ini yang termasuk besaran turunan adalah ...', ['panjang', 'massa', 'kecepatan', 'waktu'], 3],
                ],
                'essay' => [
                    ['Jelaskan perbedaan besaran pokok dan besaran turunan, lalu berikan masing-masing dua contoh.', 'Besaran pokok adalah besaran yang satuannya sudah ditetapkan dan tidak diturunkan dari besaran lain, contohnya panjang dan massa. Besaran turunan diturunkan dari besaran pokok, contohnya luas dan kecepatan.'],
                    ['Mengapa kita perlu menggunakan satuan baku dalam pengukuran?', 'Satuan baku sama di mana saja sehingga hasil pengukuran dapat dibandingkan dan dipahami semua orang, tidak seperti satuan tidak baku seperti hasta atau jengkal yang berbeda-beda.'],
                    ['Sebutkan langkah-langkah mengukur massa sebuah batu dengan neraca lengan.', 'Pastikan neraca seimbang pada angka nol, letakkan batu di piringan, geser anak timbangan sampai seimbang, lalu baca massa dari jumlah angka pada lengan.'],
                ],
            ],
            [
                'title' => 'Ulangan Harian 2: Klasifikasi Makhluk Hidup',
                'state' => 'running',
                'multiple_choice' => [
                    ['Pengelompokan makhluk hidup berdasarkan ciri-cirinya disebut ...', ['klasifikasi', 'evolusi', 'adaptasi', 'metabolisme'], 1],
                    ['Tingkatan takson yang paling tinggi adalah ...', ['spesies', 'genus', 'kerajaan', 'famili'], 3],
                    ['Kucing dan harimau termasuk dalam satu famili, yaitu ...', ['Canidae', 'Felidae', 'Bovidae', 'Equidae'], 2],
                    ['Ilmuwan yang memperkenalkan tata nama ganda adalah ...', ['Charles Darwin', 'Gregor Mendel', 'Carolus Linnaeus', 'Robert Hooke'], 3],
                    ['Tumbuhan yang berkembang biak dengan spora dan tidak berbunga adalah ...', ['mangga', 'paku', 'padi', 'jagung'], 2],
                ],
                'essay' => [
                    ['Jelaskan dua manfaat klasifikasi makhluk hidup.', 'Klasifikasi memudahkan kita mempelajari dan mengenali makhluk hidup yang jumlahnya sangat banyak, serta memperlihatkan hubungan kekerabatan antar makhluk hidup.'],
                    ['Apa yang dimaksud dengan tata nama ganda? Tuliskan contohnya.', 'Tata nama ganda memberi nama ilmiah dengan dua kata, kata pertama nama genus dan kata kedua nama spesies, contohnya Oryza sativa untuk padi.'],
                    ['Bagaimana cara membuat kunci determinasi sederhana?', 'Kunci determinasi dibuat dengan menuliskan ciri-ciri makhluk hidup secara berpasangan yang saling berlawanan, lalu mengikuti pilihan sampai nama makhluk hidup ditemukan.'],
                ],
            ],
            [
                'title' => 'Ulangan Harian 3: Suhu dan Kalor',
                'state' => 'paused',
                'multiple_choice' => [
                    ['Alat untuk mengukur suhu adalah ...', ['barometer', 'termometer', 'higrometer', 'amperemeter'], 2],
                    ['Air membeku pada suhu ... pada skala Celcius.', ['0 °C', '32 °C', '100 °C', '273 °C'], 1],
                    ['Perpindahan kalor tanpa zat perantara disebut ...', ['konduksi', 'konveksi', 'radiasi', 'evaporasi'], 3],
                    ['Suhu 50 °C sama dengan ... Kelvin.', ['223 K', '273 K', '323 K', '373 K'], 3],
                    ['Benda yang menghantarkan kalor dengan baik disebut ...', ['isolator', 'konduktor', 'resistor', 'kapasitor'], 2],
                ],
                'essay' => [
                    ['Jelaskan perbedaan suhu dan kalor.', 'Suhu adalah ukuran derajat panas atau dingin suatu benda, sedangkan kalor adalah energi panas yang berpindah dari benda bersuhu tinggi ke benda bersuhu rendah.'],
                    ['Mengapa panci masak dibuat dari logam, sedangkan gagangnya dari plastik atau kayu?', 'Logam adalah konduktor yang menghantarkan kalor dengan baik sehingga makanan cepat panas, sedangkan plastik atau kayu adalah isolator sehingga gagang tidak ikut panas dan aman dipegang.'],
                    ['Jelaskan terjadinya angin laut pada siang hari sebagai contoh konveksi.', 'Pada siang hari daratan lebih cepat panas daripada laut, udara di darat naik dan udara dingin dari laut bergerak mengisi tempatnya sehingga bertiup angin laut.'],
                ],
            ],
        ];
    }
}
