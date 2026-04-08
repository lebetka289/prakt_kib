<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/community', [CommunityController::class, 'index'])->name('community');
Route::get('/profile/avatar/{user}', [ProfileController::class, 'avatar'])->name('profile.avatar');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/edit', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/community/groups/{group}/messages', [CommunityController::class, 'storeGroupMessage'])->name('community.group.message.store');

    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function () {
        Route::get('/dashboard', [ParentController::class, 'dashboard'])->name('dashboard');
        Route::post('/children', [ParentController::class, 'storeChild'])->name('child.store');
        Route::get('/children/{child}', [ParentController::class, 'childShow'])->name('child.show');
        Route::get('/children/{child}/teacher', [ParentController::class, 'teacherProfile'])->name('child.teacher');
        Route::post('/makeup-requests', [ParentController::class, 'storeMakeupRequest'])->name('makeup.store');
        Route::post('/children/{child}/chat/manager', [ParentController::class, 'storeManagerChat'])->name('child.chat.manager');
        Route::post('/children/{child}/chat/parent-group', [ParentController::class, 'storeParentGroupChat'])->name('child.chat.parent-group');
        Route::get('/children/{child}/chat/stream', [ParentController::class, 'chatStream'])->name('child.chat.stream');
        Route::post('/groups/{group}/parent-group-chat', [ParentController::class, 'storeParentGroupChatForGroup'])->name('group.parent-chat.store');
        Route::post('/children/{child}/pay-test', [ParentController::class, 'testPayMonth'])->name('child.pay-test');
        Route::post('/children/{child}/assistant', [ParentController::class, 'assistantSuggest'])->name('child.assistant');
        Route::post('/children/{child}/projects', [ParentController::class, 'storeProject'])->name('child.project.store');
        Route::post('/children/{child}/roadmap', [ParentController::class, 'storeRoadmap'])->name('child.roadmap.store');
        Route::post('/children/{child}/challenges', [ParentController::class, 'storeChallenge'])->name('child.challenge.store');
        Route::get('/children/{child}/report', [ParentController::class, 'report'])->name('child.report');
    });

    Route::middleware('role:manager')->prefix('manager')->name('manager.')->group(function () {
        Route::get('/dashboard', [ManagerController::class, 'dashboard'])->name('dashboard');
        Route::patch('/makeup-requests/{makeupRequest}', [ManagerController::class, 'reviewMakeupRequest'])->name('makeup.review');
        Route::patch('/groups/{group}/assign-teacher', [ManagerController::class, 'assignTeacher'])->name('group.assign-teacher');
        Route::patch('/teachers/{teacherProfile}/work-days', [ManagerController::class, 'updateTeacherWorkDays'])->name('teacher.work-days');
        Route::post('/chat/parent', [ManagerController::class, 'storeParentChat'])->name('chat.parent');
        Route::post('/groups/{group}/parent-group-chat', [ManagerController::class, 'storeParentGroupChat'])->name('group.parent-chat.store');
        Route::delete('/children/{child}', [ManagerController::class, 'destroyChild'])->name('child.destroy');
    });

    Route::middleware('role:child')->prefix('child')->name('child.')->group(function () {
        Route::get('/dashboard', [ChildController::class, 'dashboard'])->name('dashboard');
        Route::post('/projects', [ChildController::class, 'storeProject'])->name('project.store');
        Route::patch('/challenges/{challenge}/complete', [ChildController::class, 'completeChallenge'])->name('challenge.complete');
    });

    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [TeacherController::class, 'dashboard'])->name('dashboard');
        Route::get('/grades', [TeacherController::class, 'gradesPage'])->name('grades.page');
        Route::patch('/lessons/{lesson}/conducted', [TeacherController::class, 'setLessonConducted'])->name('lesson.conducted');
        Route::post('/children/{child}/attendance', [TeacherController::class, 'markAttendance'])->name('attendance.store');
        Route::post('/groups/{group}/lessons/{lesson}/attendance-bulk', [TeacherController::class, 'bulkLessonAttendance'])->name('lesson.attendance-bulk');
        Route::post('/groups/{group}/attendance', [TeacherController::class, 'storeGroupAttendance'])->name('group.attendance.store');
        Route::post('/children/{child}/grades', [TeacherController::class, 'storeGrade'])->name('grades.store');
        Route::post('/groups/{group}/grades', [TeacherController::class, 'storeGroupGrade'])->name('group.grades.store');
        Route::post('/groups/{group}/grades-bulk', [TeacherController::class, 'storeBulkGroupGrades'])->name('group.grades.bulk');
        Route::patch('/calendar/lessons/{lesson}', [TeacherController::class, 'updateLessonFromCalendar'])->name('calendar.lesson.update');
        Route::post('/calendar/lessons/{lesson}/grade', [TeacherController::class, 'quickGradeFromCalendar'])->name('calendar.lesson.grade');
        Route::post('/groups/{group}/homework', [TeacherController::class, 'assignHomework'])->name('homework.store');
        Route::post('/groups/{group}/group-channel', [TeacherController::class, 'postGroupChannel'])->name('group-channel.store');
        Route::post('/children/{child}/roadmap', [TeacherController::class, 'storeChildRoadmap'])->name('child.roadmap.store');
        Route::post('/children/{child}/challenges', [TeacherController::class, 'storeChildChallenge'])->name('child.challenge.store');
        Route::post('/children/{child}/cyber-coins', [TeacherController::class, 'addCyberCoins'])->name('cyber-coins.store');
        Route::post('/children/{child}/reports', [TeacherController::class, 'sendReport'])->name('reports.store');
    });
});
