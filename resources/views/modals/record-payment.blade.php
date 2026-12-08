<flux:modal name="record-payment" class="w-full max-w-xl">
    <div class="mb-5">
        <flux:heading size="lg">{{ ($currentRole ?? null) === \App\Enums\Role::Landlord ? 'Record a payment' : 'Record a cash payment' }}</flux:heading>
        <flux:text class="mt-1">{{ ($currentRole ?? null) === \App\Enums\Role::Landlord ? 'It goes onto the tenant\'s oldest unpaid invoice and they get an SMS receipt.' : 'Your landlord approves it before it counts.' }}</flux:text>
    </div>
    @include('forms.record-payment', ['inModal' => true])
</flux:modal>
