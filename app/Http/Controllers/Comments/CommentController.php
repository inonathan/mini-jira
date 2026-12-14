<?php

namespace App\Http\Controllers\Comments;

use App\Actions\Comments\AddComment;
use App\Actions\Comments\UpdateComment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\DeleteCommentRequest;
use App\Http\Requests\Comments\StoreCommentRequest;
use App\Http\Requests\Comments\UpdateCommentRequest;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Team $team, Project $project, Ticket $ticket, AddComment $addComment): RedirectResponse
    {
        $addComment->handle($ticket, $request->user(), $request->string('body')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Commentaire publié.']);

        return back();
    }

    public function update(UpdateCommentRequest $request, Team $team, Project $project, Ticket $ticket, Comment $comment, UpdateComment $updateComment): RedirectResponse
    {
        $updateComment->handle($comment, $request->string('body')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Commentaire modifié.']);

        return back();
    }

    public function destroy(DeleteCommentRequest $request, Team $team, Project $project, Ticket $ticket, Comment $comment): RedirectResponse
    {
        $comment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Commentaire supprimé.']);

        return back();
    }
}
