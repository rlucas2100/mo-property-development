<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AnalyticsDailyStatistic;
use App\Models\AnalyticsEvent;
use App\Models\Booking;
use App\Models\Charge;
use App\Models\ComplianceItem;
use App\Models\Contact;
use App\Models\ConversionEvent;
use App\Models\CookiePreference;
use App\Models\Document;
use App\Models\Enquiry;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\Photo;
use App\Models\Property;
use App\Models\PropertyStatistic;
use App\Models\Task;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Viewing;
use App\Services\Analytics\Dashboard;
use App\Services\ImagePipeline;
use App\Services\Reminders;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Removes the made-up tenants, repairs, messages, bookings and money that come
 * with a fresh install, so real records can be added. The homes, areas and
 * places stay, as do anything added by hand. Can also make them again, to
 * match the homes after the way they're let has changed.
 */
class SampleDataController extends Controller
{
    public function destroy(ImagePipeline $images, Reminders $reminders): RedirectResponse
    {
        $removed = $this->remove($images);

        try {
            $reminders->sync();
        } catch (Throwable $e) {
            report($e);
        }
        Dashboard::flush();

        Activity::log('sample_removed', 'Sample data removed');
        $this->toast($removed ? 'The sample data has been removed. Everything you added yourself is still here.' : 'There was no sample data left to remove.');

        return to_route('admin.dashboard');
    }

    /** Take the made-up records away and add a fresh set that fits the homes as they are now. */
    public function refresh(ImagePipeline $images): RedirectResponse
    {
        if (! Tenant::query()->where('is_sample', true)->exists()) {
            $this->toast('There is no sample data to make again.', 'error');

            return back();
        }
        if (! SampleDataSeeder::ready()) {
            $this->toast('The sample data needs the starter homes, and one of them has been deleted, so it was left as it is.', 'error');

            return back();
        }

        @set_time_limit(300);
        $this->remove($images);
        (new SampleDataSeeder)->run();   // also brings back the statistics and works out the reminders
        Dashboard::flush();

        Activity::log('sample_refreshed', 'Sample data made again');
        $this->toast('The sample data has been made again, to match the homes as they are now.');

        return to_route('admin.dashboard');
    }

    /** @return int how many records were removed (not counting the statistics) */
    private function remove(ImagePipeline $images): int
    {
        return DB::transaction(function () use ($images) {
            $count = 0;
            $issues = Issue::query()->where('is_sample', true)->pluck('id');
            $tenancies = Tenancy::query()->where('is_sample', true)->pluck('id');
            $bookings = Booking::query()->where('is_sample', true)->pluck('id');

            Photo::query()->where('photoable_type', 'issue')->whereIn('photoable_id', $issues)->get()->each(fn (Photo $p) => $images->delete($p));
            Document::query()->where(fn ($q) => $q->where('documentable_type', 'issue')->whereIn('documentable_id', $issues))
                ->orWhere(fn ($q) => $q->where('documentable_type', 'tenancy')->whereIn('documentable_id', $tenancies))
                ->get()->each(function (Document $d) {
                    Storage::disk('local')->delete($d->path);
                    $d->delete();
                });

            PaymentRequest::query()->whereIn('tenancy_id', $tenancies)->orWhereIn('booking_id', $bookings)->delete();

            // The made-up statistics.
            foreach ([AnalyticsEvent::class, AnalyticsDailyStatistic::class, PropertyStatistic::class, ConversionEvent::class, CookiePreference::class] as $model) {
                $model::query()->where('is_sample', true)->delete();
            }

            foreach ([Payment::class, Charge::class, Viewing::class, Enquiry::class, Message::class, Issue::class, Expense::class, Booking::class, Tenancy::class, ComplianceItem::class, Contact::class, Task::class] as $model) {
                $count += $model::query()->where('is_sample', true)->delete();
            }
            $count += Tenant::query()->where('is_sample', true)->forceDelete();
            $count += Property::query()->where('is_sample', true)->forceDelete();

            // Automatic jobs about records that no longer exist.
            foreach (['issue' => Issue::class, 'tenancy' => Tenancy::class, 'booking' => Booking::class, 'property' => Property::class] as $alias => $model) {
                Task::query()->where('taskable_type', $alias)->whereNotIn('taskable_id', $model::query()->withoutGlobalScopes()->select('id'))->delete();
            }
            // History lines about them too.
            foreach (array_keys(Relation::morphMap()) as $alias) {
                $model = Relation::getMorphedModel($alias);
                Activity::query()->where('subject_type', $alias)->whereNotIn('subject_id', $model::query()->withoutGlobalScopes()->select('id'))->delete();
            }

            return $count;
        });
    }
}
