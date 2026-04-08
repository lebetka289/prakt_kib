<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\ChatMessage;
use App\Models\Child;
use App\Models\ChildMonthPayment;
use App\Models\Group;
use App\Models\Homework;
use App\Models\Lesson;
use App\Models\Location;
use App\Models\ManagerProfile;
use App\Models\ParentProfile;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Models\TeacherProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $parent = User::updateOrCreate(
            ['phone' => '+79990000001'],
            ['name' => 'Родитель Демонстрация', 'role' => 'parent', 'password' => Hash::make('password')]
        );
        $manager = User::updateOrCreate(
            ['phone' => '+79990000002'],
            ['name' => 'Менеджер Демонстрация', 'role' => 'manager', 'password' => Hash::make('password')]
        );
        $teacher = User::updateOrCreate(
            ['phone' => '+79990000003'],
            ['name' => 'Преподаватель Демонстрация', 'role' => 'teacher', 'password' => Hash::make('password')]
        );
        $childUser = User::updateOrCreate(
            ['phone' => '+79990000004'],
            ['name' => 'Иван Петров (ученик)', 'role' => 'child', 'password' => Hash::make('password')]
        );

        $parentProfile = ParentProfile::firstOrCreate(['user_id' => $parent->id]);
        $managerProfile = ManagerProfile::firstOrCreate(['user_id' => $manager->id]);
        $teacherProfile = TeacherProfile::firstOrCreate(
            ['user_id' => $teacher->id],
            ['specialization' => 'GameDev и Python']
        );

        $location = Location::firstOrCreate([
            'name' => 'KiberOne Центр',
            'address' => 'ул. Центральная, 1',
            'city' => 'Москва',
        ]);

        $managerProfile->locations()->syncWithoutDetaching([$location->id]);

        $group = Group::firstOrCreate([
            'name' => 'KIB-101',
            'location_id' => $location->id,
            'teacher_profile_id' => $teacherProfile->id,
        ]);

        $child = Child::updateOrCreate([
            'parent_profile_id' => $parentProfile->id,
            'full_name' => 'Иван Петров',
        ], [
            'birth_date' => '2014-05-20',
            'parent_profile_id' => $parentProfile->id,
            'group_id' => $group->id,
            'user_id' => $childUser->id,
            'cyber_coins' => 12,
        ]);

        if (! SchoolSetting::query()->exists()) {
            SchoolSetting::query()->create([
                'monthly_price_rub' => 5800,
                'lessons_per_month' => 8,
            ]);
        }

        $settingsRow = SchoolSetting::query()->first();
        ChildMonthPayment::query()->updateOrCreate(
            [
                'child_id' => $child->id,
                'year_month' => now()->format('Y-m'),
            ],
            [
                'amount_rub' => $settingsRow?->monthly_price_rub ?? 5800,
                'lessons_purchased' => $settingsRow?->lessons_per_month ?? 8,
                'status' => 'paid_test',
                'paid_at' => now(),
            ]
        );

        $monday = Carbon::now()->startOfWeek(Carbon::MONDAY)->setTime(16, 0, 0);
        $slots = [
            [$monday->copy()->addDays(0), 'Введение в Scratch', 'Собрать мини-проект «Кот»'],
            [$monday->copy()->addDays(2), 'Циклы и переменные', 'Задания 1–3 из буклета'],
            [$monday->copy()->addDays(4), 'События и координаты', 'Подготовить презентацию 2 слайда'],
        ];

        foreach ($slots as [$start, $topic, $hw]) {
            $lesson = Lesson::updateOrCreate(
                [
                    'group_id' => $group->id,
                    'topic' => $topic,
                    'starts_at' => $start,
                ],
                [
                    'ends_at' => $start->copy()->addMinutes(90),
                ]
            );
            Homework::query()->updateOrCreate(
                ['lesson_id' => $lesson->id],
                ['description' => $hw]
            );

            Attendance::updateOrCreate(
                ['child_id' => $child->id, 'lesson_id' => $lesson->id],
                [
                    'is_present' => $topic !== 'Циклы и переменные',
                    'status' => $topic === 'Циклы и переменные' ? 'absent' : 'present',
                ]
            );
        }

        ChatMessage::query()->firstOrCreate(
            [
                'sender_id' => $teacher->id,
                'group_id' => $group->id,
                'channel' => 'group',
            ],
            [
                'recipient_id' => null,
                'message' => 'Добро пожаловать в группу KIB-101! Здесь будут объявления и отчёты.',
            ]
        );

        ChatMessage::query()->firstOrCreate(
            [
                'sender_id' => $parent->id,
                'recipient_id' => $manager->id,
                'channel' => 'manager',
            ],
            [
                'group_id' => null,
                'message' => 'Здравствуйте! Подскажите, можно ли перенести занятие на субботу?',
            ]
        );

        ChatMessage::query()->firstOrCreate(
            [
                'sender_id' => $manager->id,
                'recipient_id' => $parent->id,
                'channel' => 'manager',
            ],
            [
                'group_id' => null,
                'message' => 'Добрый день! Да, выберите слот в форме отработки в личном кабинете.',
            ]
        );

        $this->call(KiberOneContentSeeder::class);
    }
}
