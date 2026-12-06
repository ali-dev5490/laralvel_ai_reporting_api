<?php

declare(strict_types=1);

namespace AliDev\AiReports\Http\Controllers;

use AliDev\AiReports\Models\AiReportRule;
use AliDev\AiReports\Models\AiReportRuleAudit;
use AliDev\AiReports\Rules\RuleEngine;
use AliDev\AiReports\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminRuleController extends Controller
{
    public function __construct(
        private readonly RuleEngine $ruleEngine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): JsonResponse
    {
        $this->authorizeManage();

        return response()->json(AiReportRule::query()->orderBy('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManage();
        $data = $request->validate([
            'type' => ['required', 'string'],
            'target' => ['required', 'string'],
            'role' => ['nullable', 'string'],
            'except_role' => ['nullable', 'string'],
            'payload' => ['nullable', 'string'],
            'active' => ['boolean'],
        ]);

        try {
            $this->ruleEngine->validateRulePayload($data['type'], $data['target'], $data['payload'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $rule = AiReportRule::query()->create([
            ...$data,
            'created_by' => $request->user()?->id,
            'active' => $data['active'] ?? true,
        ]);

        AiReportRuleAudit::query()->create([
            'rule_id' => $rule->id,
            'user_id' => $request->user()?->id,
            'action' => 'created',
            'new_values' => $rule->toArray(),
        ]);

        $this->ruleEngine->refresh();
        $this->auditLogger->log('rule.created', ['rule_id' => $rule->id]);

        return response()->json($rule, 201);
    }

    public function update(int $id, Request $request): JsonResponse
    {
        $this->authorizeManage();
        $rule = AiReportRule::query()->findOrFail($id);
        $old = $rule->toArray();
        $data = $request->validate([
            'type' => ['sometimes', 'string'],
            'target' => ['sometimes', 'string'],
            'role' => ['nullable', 'string'],
            'except_role' => ['nullable', 'string'],
            'payload' => ['nullable', 'string'],
            'active' => ['boolean'],
        ]);

        if (isset($data['type'], $data['target'])) {
            $this->ruleEngine->validateRulePayload($data['type'], $data['target'], $data['payload'] ?? $rule->payload);
        }

        $rule->update($data);

        AiReportRuleAudit::query()->create([
            'rule_id' => $rule->id,
            'user_id' => $request->user()?->id,
            'action' => 'updated',
            'old_values' => $old,
            'new_values' => $rule->fresh()->toArray(),
        ]);

        $this->ruleEngine->refresh();
        $this->auditLogger->log('rule.updated', ['rule_id' => $rule->id]);

        return response()->json($rule->fresh());
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $this->authorizeManage();
        $rule = AiReportRule::query()->findOrFail($id);
        $old = $rule->toArray();
        $rule->delete();

        AiReportRuleAudit::query()->create([
            'rule_id' => $id,
            'user_id' => $request->user()?->id,
            'action' => 'deleted',
            'old_values' => $old,
        ]);

        $this->ruleEngine->refresh();

        return response()->json(['deleted' => true]);
    }

    private function authorizeManage(): void
    {
        abort_unless(Gate::allows('ai-reports.manage-rules'), 403);
    }
}
