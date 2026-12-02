<section class="crm-card p-3 mt-4">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="h6 mb-1">{{ $allocationTitle }}</h4>
            <p class="small text-secondary mb-0">{{ number_format($allocationPreview['count']) }} records mapped to recipients.</p>
            <p class="small text-secondary mb-0">Employee visibility: {{ \Illuminate\Support\Carbon::parse($allocationPreview['visibility_from'])->format('M j, Y') }} – {{ \Illuminate\Support\Carbon::parse($allocationPreview['visibility_until'])->format('M j, Y') }}</p>
        </div>
    </div>

    @foreach($allocationPreview['allocations'] as $allocation)
        <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                <strong>{{ $allocation['recipient_name'] }}</strong>
                <span class="badge text-bg-primary">{{ number_format($allocation['count']) }} {{ \Illuminate\Support\Str::plural('record', $allocation['count']) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Serial No.</th>
                            <th scope="col">Unique Code</th>
                            <th scope="col">Business name</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allocation['data'] as $dataRecord)
                            <tr>
                                <td>{{ $dataRecord['id'] }}</td>
                                <td><code>{{ $dataRecord['business_code'] }}</code></td>
                                <td>{{ $dataRecord['business_name'] ?: 'Unnamed record' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</section>
