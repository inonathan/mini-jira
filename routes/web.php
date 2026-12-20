<?php

use App\Http\Controllers\Comments\AttachmentController;
use App\Http\Controllers\Comments\CommentController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\Projects\BoardController;
use App\Http\Controllers\Projects\LabelController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Sprints\SprintController;
use App\Http\Controllers\Teams\AcceptInvitationController;
use App\Http\Controllers\Teams\InvitationController;
use App\Http\Controllers\Teams\MembershipController;
use App\Http\Controllers\Teams\RoleController;
use App\Http\Controllers\Teams\TeamController;
use App\Http\Controllers\Tickets\TicketAssigneeController;
use App\Http\Controllers\Tickets\TicketController;
use App\Http\Controllers\Tickets\TicketSprintController;
use App\Http\Controllers\Tickets\TicketStatusController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::post('demo', [DemoController::class, 'start'])->middleware('throttle:demo')->name('demo.start');

Route::get('invitations/{token}', [AcceptInvitationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('invitations.show');

Route::post('invitations/{token}', [AcceptInvitationController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('invitations.accept');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [TeamController::class, 'index'])->name('dashboard');

    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');

    Route::get('teams', [TeamController::class, 'index'])->name('teams.index');
    Route::post('teams', [TeamController::class, 'store'])->middleware('throttle:10,1')->name('teams.store');
    Route::get('teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('teams/{team}/members', [TeamController::class, 'members'])->name('teams.members.index');
    Route::patch('teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::delete('teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');
    Route::get('teams/{team}/roles', [RoleController::class, 'show'])->name('teams.roles');

    // Les liaisons imbriquées sont limitées à l'équipe de l'adresse.
    Route::scopeBindings()->group(function () {
        Route::patch('teams/{team}/members/{membership}', [MembershipController::class, 'update'])->name('teams.members.update');
        Route::delete('teams/{team}/members/{membership}', [MembershipController::class, 'destroy'])->name('teams.members.destroy');

        Route::post('teams/{team}/invitations', [InvitationController::class, 'store'])->middleware('throttle:10,1')->name('teams.invitations.store');
        Route::delete('teams/{team}/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('teams.invitations.destroy');

        Route::post('teams/{team}/projects', [ProjectController::class, 'store'])->middleware('throttle:20,1')->name('teams.projects.store');
        Route::get('teams/{team}/projects/{project}', [ProjectController::class, 'show'])->name('teams.projects.show');
        Route::get('teams/{team}/projects/{project}/settings', [ProjectController::class, 'settings'])->name('teams.projects.settings');
        Route::patch('teams/{team}/projects/{project}', [ProjectController::class, 'update'])->name('teams.projects.update');
        Route::post('teams/{team}/projects/{project}/archive', [ProjectController::class, 'archive'])->name('teams.projects.archive');
        Route::delete('teams/{team}/projects/{project}/archive', [ProjectController::class, 'restore'])->name('teams.projects.restore');

        Route::get('teams/{team}/projects/{project}/board', [BoardController::class, 'show'])->name('teams.projects.board');

        Route::get('teams/{team}/projects/{project}/sprints', [SprintController::class, 'index'])->name('teams.projects.sprints.index');
        Route::post('teams/{team}/projects/{project}/sprints', [SprintController::class, 'store'])->name('teams.projects.sprints.store');
        Route::patch('teams/{team}/projects/{project}/sprints/{sprint}', [SprintController::class, 'update'])->name('teams.projects.sprints.update');
        Route::delete('teams/{team}/projects/{project}/sprints/{sprint}', [SprintController::class, 'destroy'])->name('teams.projects.sprints.destroy');
        Route::post('teams/{team}/projects/{project}/sprints/{sprint}/start', [SprintController::class, 'start'])->name('teams.projects.sprints.start');
        Route::post('teams/{team}/projects/{project}/sprints/{sprint}/complete', [SprintController::class, 'complete'])->name('teams.projects.sprints.complete');

        Route::post('teams/{team}/projects/{project}/labels', [LabelController::class, 'store'])->name('teams.projects.labels.store');
        Route::patch('teams/{team}/projects/{project}/labels/{label}', [LabelController::class, 'update'])->name('teams.projects.labels.update');
        Route::delete('teams/{team}/projects/{project}/labels/{label}', [LabelController::class, 'destroy'])->name('teams.projects.labels.destroy');

        Route::get('teams/{team}/projects/{project}/tickets/create', [TicketController::class, 'create'])->name('teams.projects.tickets.create');
        Route::post('teams/{team}/projects/{project}/tickets', [TicketController::class, 'store'])->middleware('throttle:60,1')->name('teams.projects.tickets.store');
        Route::get('teams/{team}/projects/{project}/tickets/{ticket}', [TicketController::class, 'show'])->name('teams.projects.tickets.show');
        Route::patch('teams/{team}/projects/{project}/tickets/{ticket}', [TicketController::class, 'update'])->name('teams.projects.tickets.update');
        Route::delete('teams/{team}/projects/{project}/tickets/{ticket}', [TicketController::class, 'destroy'])->name('teams.projects.tickets.destroy');
        Route::patch('teams/{team}/projects/{project}/tickets/{ticket}/status', [TicketStatusController::class, 'update'])->name('teams.projects.tickets.status');
        Route::post('teams/{team}/projects/{project}/tickets/{ticket}/comments', [CommentController::class, 'store'])->middleware('throttle:30,1')->name('teams.projects.tickets.comments.store');
        Route::patch('teams/{team}/projects/{project}/tickets/{ticket}/comments/{comment}', [CommentController::class, 'update'])->name('teams.projects.tickets.comments.update');
        Route::delete('teams/{team}/projects/{project}/tickets/{ticket}/comments/{comment}', [CommentController::class, 'destroy'])->name('teams.projects.tickets.comments.destroy');

        Route::post('teams/{team}/projects/{project}/tickets/{ticket}/attachments', [AttachmentController::class, 'store'])->middleware('throttle:20,1')->name('teams.projects.tickets.attachments.store');
        Route::get('teams/{team}/projects/{project}/tickets/{ticket}/attachments/{attachment}', [AttachmentController::class, 'show'])->name('teams.projects.tickets.attachments.show');
        Route::delete('teams/{team}/projects/{project}/tickets/{ticket}/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('teams.projects.tickets.attachments.destroy');

        Route::patch('teams/{team}/projects/{project}/tickets/{ticket}/sprint', [TicketSprintController::class, 'update'])->name('teams.projects.tickets.sprint');
        Route::patch('teams/{team}/projects/{project}/tickets/{ticket}/assignee', [TicketAssigneeController::class, 'update'])->name('teams.projects.tickets.assignee');
    });
});

require __DIR__.'/settings.php';
