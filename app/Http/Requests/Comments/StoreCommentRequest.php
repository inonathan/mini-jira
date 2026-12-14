<?php

namespace App\Http\Requests\Comments;

use App\Models\Membership;
use App\Models\Project;
use App\Support\Mentions;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('interact', $this->route('ticket'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:5000']];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->has('body') && ! $this->mentionsAreMembers((string) $this->input('body'))) {
                $validator->errors()->add('body', 'Une personne mentionnée ne fait pas partie de l’équipe.');
            }
        }];
    }

    protected function mentionsAreMembers(string $body): bool
    {
        $ids = Mentions::userIds($body);

        if ($ids === []) {
            return true;
        }

        /** @var Project $project */
        $project = $this->route('project');

        return Membership::query()->where('team_id', $project->team_id)->whereIn('user_id', $ids)->count() === count($ids);
    }
}
