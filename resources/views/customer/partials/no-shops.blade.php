<div class="d-card empty-state">
    <i class="bi bi-shop" aria-hidden="true"></i>
    {{ __('No restaurants or shops are open yet. You can still send a parcel or book a ride.') }}
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
        <a href="{{ route('customer.request.create', ['type' => 'parcel_delivery']) }}" class="btn btn-navy"><i class="bi bi-box-seam me-1" aria-hidden="true"></i> {{ __('Send a parcel') }}</a>
        <a href="{{ route('customer.request.create', ['type' => 'personal_pickup']) }}" class="btn btn-outline-secondary"><i class="bi bi-person-walking me-1" aria-hidden="true"></i> {{ __('Book a ride') }}</a>
    </div>
</div>
