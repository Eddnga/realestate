<flux:modal name="move-in" class="w-full max-w-3xl">
    <div class="mb-5">
        <flux:heading size="lg">Move in a tenant</flux:heading>
        <flux:text class="mt-1">They'll get an SMS with their rent, due day and how to pay, and can log in with their phone number.</flux:text>
    </div>
    @include('forms.move-in', ['inModal' => true])
</flux:modal>
