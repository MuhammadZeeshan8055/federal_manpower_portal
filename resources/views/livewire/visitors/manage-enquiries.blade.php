<div
    class="master-page"
    @if (! $denied)
        wire:poll.10s
    @endif
    @portal-feature-shown.window="
        if ($event.detail && $event.detail.module === 'visitors' && $event.detail.feature === 'enquiries') {
            $wire.$refresh();
        }
    "
>
    @if ($denied)
        <div class="panel empty-card">
            <h3>No access</h3>
            <p>You do not have permission to view website enquiries.</p>
        </div>
    @else
        @if ($successMessage !== '')
            <div
                class="portal-toast portal-toast--{{ $toastType }}"
                wire:key="enquiry-toast-{{ $toastVersion }}"
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 5000)"
                x-show="show"
                role="status"
            >
                <span class="portal-toast__copy">
                    <small>{{ $toastType === 'danger' ? 'Deleted' : 'Success' }}</small>
                    <strong>{{ $successMessage }}</strong>
                </span>
            </div>
        @endif

        <section class="panel master-list-panel">
            <div class="panel__header">
                <div>
                    <p class="panel__eyebrow">VISITORS</p>
                    <h3>Website enquiries</h3>
                </div>

                <label class="master-search">
                    <span class="master-search__icon" aria-hidden="true">
                        @include('partials.icon', ['name' => 'search'])
                    </span>
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search name, email, message..."
                        aria-label="Search enquiries"
                    >
                </label>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Type</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th class="master-actions-heading">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enquiries as $enquiry)
                            <tr wire:key="enquiry-{{ $enquiry->id }}">
                                <td>{{ $enquiry->created_at?->format('d M Y') }}</td>
                                <td>{{ $enquiry->name }}</td>
                                <td>
                                    {{ $enquiry->email }}
                                    @if ($enquiry->phone)
                                        <div class="muted">{{ $enquiry->phone }}</div>
                                    @endif
                                </td>
                                <td>{{ $enquiry->enquiry_type ?: '—' }}</td>
                                <td>{{ $enquiry->message }}</td>
                                <td>
                                    @if ($enquiry->is_read)
                                        <span class="status">Read</span>
                                    @else
                                        <span class="status status--interview">New</span>
                                    @endif
                                </td>
                                <td class="master-row-actions">
                                    @if (! $enquiry->is_read)
                                        <button type="button" class="row-action row-action--edit" wire:click="markRead({{ $enquiry->id }})">
                                            <span>Mark read</span>
                                        </button>
                                    @endif
                                    @if ($canManage)
                                        <button
                                            type="button"
                                            class="row-action row-action--delete"
                                            wire:click="deleteEnquiry({{ $enquiry->id }})"
                                            wire:confirm="Delete this enquiry?"
                                        >
                                            <span>Delete</span>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="muted">No website enquiries yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($enquiries)
                {{ $enquiries->links() }}
            @endif
        </section>
    @endif
</div>
