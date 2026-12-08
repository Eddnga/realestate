<flux:modal name="report-problem" class="w-full max-w-xl">
    <div class="mb-5">
        <flux:heading size="lg">Report a problem</flux:heading>
        <flux:text class="mt-1">The caretaker gets an SMS straight away. Photos help them bring the right tools.</flux:text>
    </div>
    @include('forms.report-problem', ['inModal' => true])
</flux:modal>
