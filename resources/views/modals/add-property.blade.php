<flux:modal name="add-property" class="w-full max-w-xl">
    <div class="mb-5">
        <flux:heading size="lg">Add a property</flux:heading>
        <flux:text class="mt-1">A building, a plot of bedsitters or a row of shops. You'll add its units next.</flux:text>
    </div>
    @include('forms.property', ['inModal' => true, 'property' => new \App\Models\Property(['type' => 'residential', 'missing_reading_rule' => 'hold'])])
</flux:modal>
