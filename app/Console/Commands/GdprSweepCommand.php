<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AuditSubmission;
use App\Models\OutboundEmail;
use App\Models\ResourceLead;
use App\Support\AuditErasure;
use Cg\Cms\Models\FormSubmission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The retention sweep, from the runbook and the privacy notice.
 *
 *   unsent submissions       deleted 90 days after submission
 *   sent submissions         deleted 24 months after sending
 *   guide leads, no consent  deleted 90 days after the guide was last sent,
 *                            with their submission mirror and email log rows
 *                            (download counts stay, without the lead)
 *   orphaned email log rows  deleted after 24 months
 *   orphaned audit PDFs      deleted
 *
 * Scheduled daily in routes/console.php (quarterly was enough for audits,
 * not for a 90-day promise), where the live site relied on somebody
 * remembering. A client worth keeping for seven years should be
 * archived elsewhere before their 24 months are up, as the runbook says.
 */
final class GdprSweepCommand extends Command
{
    protected $signature = 'gdpr:sweep {--dry-run : Report what would be deleted without deleting it}';

    protected $description = 'Delete audit data past its retention period';

    public function handle(AuditErasure $erasure): int
    {
        $dry = (bool) $this->option('dry-run');

        $unsent = AuditSubmission::query()->where('status', '!=', 'sent')->where('submitted_at', '<', now()->subDays(90));
        $sent = AuditSubmission::query()->where('status', 'sent')->where('sent_at', '<', now()->subMonths(24));
        $orphanEmails = OutboundEmail::query()->whereNull('audit_submission_id')->where('sent_at', '<', now()->subMonths(24));
        $leads = ResourceLead::query()
            ->where('marketing_consent', false)
            ->whereRaw('coalesce(last_requested_at, created_at) < ?', [now()->subDays(ResourceLead::RETENTION_DAYS)]);

        // Counted before anything is deleted, so the report is the same
        // whether or not this is a dry run.
        $counts = [
            'unsent submissions over 90 days' => (clone $unsent)->count(),
            'sent submissions over 24 months' => (clone $sent)->count(),
            'orphaned email log rows' => (clone $orphanEmails)->count(),
            'guide leads without consent over 90 days' => (clone $leads)->count(),
        ];

        $expired = (clone $unsent)->get()->merge((clone $sent)->get());

        if (! $dry) {
            foreach ($expired as $submission) {
                $erasure->deletePdf($submission->pdf_path);
                $erasure->mirrors($submission->audit_ref)->delete();
                $submission->delete();
            }

            $orphanEmails->delete();

            (clone $leads)->get()->each(function (ResourceLead $lead): void {
                DB::transaction(function () use ($lead): void {
                    FormSubmission::query()->where('form', 'resource-gate')->where('data->email', $lead->email)->delete();
                    OutboundEmail::query()->where('to_email', $lead->email)->where('template', 'resource_delivery')->delete();
                    $lead->delete();
                });
            });
        }

        $orphanPdfs = $this->orphanedPdfs();
        $counts['orphaned PDFs'] = count($orphanPdfs);

        if (! $dry) {
            Storage::disk('local')->delete($orphanPdfs);
        }

        $this->components->info($dry ? 'Dry run. Nothing was deleted.' : 'Retention sweep complete.');

        foreach ($counts as $label => $count) {
            $this->components->twoColumnDetail(($dry ? 'Would delete ' : 'Deleted ').$label, (string) $count);
        }

        return self::SUCCESS;
    }

    /**
     * PDFs on disk that no submission points at any more.
     *
     * @return array<int, string>
     */
    private function orphanedPdfs(): array
    {
        $kept = AuditSubmission::query()->whereNotNull('pdf_path')->pluck('pdf_path')->all();

        return array_values(array_diff(Storage::disk('local')->files('audits'), $kept));
    }
}
