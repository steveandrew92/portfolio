<?php

namespace App\Http\Controllers;

use App\Services\PortfolioDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Project briefs sent from the "Ask me" chat on the home page.
 * Each brief is kept as a JSON file in storage/app/private/leads.
 */
class ConsultController extends Controller
{
    public function __construct(
        private readonly PortfolioDataService $portfolio,
    ) {}

    public function create(Request $request): View
    {
        $data = $this->portfolio->all();
        $slugs = collect($data['services']['items'])->pluck('slug')->all();
        $service = $request->query('service');

        return view('start', [
            'data' => $data,
            'service' => is_string($service) && in_array($service, $slugs, true) ? $service : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'answers' => ['required', 'array', 'max:20'],
            'answers.*.q' => ['required', 'string', 'max:120'],
            'answers.*.a' => ['required', 'string', 'max:200'],
            'website' => ['prohibited'],
        ], [
            'name.required' => 'Please tell me your name.',
            'email.required' => 'Please add your email so Stevent can reply.',
            'email.email' => 'That email does not look right.',
        ]);

        $id = 'L'.now('Asia/Jakarta')->format('ymdHis').strtoupper(Str::random(4));
        $lead = [
            'id' => $id,
            'name' => trim($input['name']),
            'email' => trim($input['email']),
            'notes' => trim((string) ($input['notes'] ?? '')),
            'answers' => array_values(array_map(
                fn (array $row) => ['q' => trim($row['q']), 'a' => trim($row['a'])],
                $input['answers'],
            )),
            'created_at' => now()->toIso8601String(),
            'ip' => $request->ip(),
        ];

        Storage::disk('local')->put(
            'leads/'.$id.'.json',
            json_encode($lead, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ['visibility' => 'private'],
        );
        Log::info('New project brief', ['lead' => $id]);

        $this->notify($lead);

        return response()->json(['ok' => true, 'id' => $id]);
    }

    /**
     * Emails the brief when the site has a real mailer set up; otherwise the file is enough.
     *
     * @param  array<string, mixed>  $lead
     */
    private function notify(array $lead): void
    {
        if (in_array(config('mail.default'), ['log', 'array', null], true)) {
            return;
        }

        $to = $this->portfolio->all()['profile']['email'] ?? null;
        if (! is_string($to) || $to === '') {
            return;
        }

        $lines = ["New project brief {$lead['id']}", '', "Name: {$lead['name']}", "Email: {$lead['email']}", ''];
        foreach ($lead['answers'] as $row) {
            $lines[] = "{$row['q']}: {$row['a']}";
        }
        if ($lead['notes'] !== '') {
            $lines[] = '';
            $lines[] = 'Notes: '.$lead['notes'];
        }

        try {
            Mail::raw(implode("\n", $lines), function ($message) use ($to, $lead) {
                $message->to($to)->replyTo($lead['email'], $lead['name'])->subject('Project brief from '.$lead['name']);
            });
        } catch (Throwable $e) {
            Log::warning('Project brief email failed', ['lead' => $lead['id'], 'error' => $e->getMessage()]);
        }
    }
}
