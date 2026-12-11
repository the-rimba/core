<x-filament-panels::page>
    @if ($lastResult)
        <x-filament::section>
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold">
                        Result for {{ $lastResult['attempt_code'] }}
                    </h3>
                    <p class="text-sm text-gray-500">
                        Score: {{ $lastResult['score'] }}% —
                        {{ $lastResult['is_passed'] ? 'PASSED' : 'FAILED' }}
                    </p>
                </div>
                <x-filament::button wire:click="clearResult">
                    Back to Assessments
                </x-filament::button>
            </div>
        </x-filament::section>
    @endif

    @if (! $activeAttemptId)
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($this->availableTests as $test)
                <x-filament::section>
                    <div class="flex flex-col justify-between gap-4">
                        <div>
                            <span class="text-xs font-mono text-primary-600">{{ $test->code }}</span>
                            <h3 class="text-base font-semibold">{{ $test->title }}</h3>
                            <p class="mt-1 text-sm text-gray-500">{{ $test->description }}</p>
                            <p class="mt-2 text-xs text-gray-400">
                                Passing Score: {{ $test->passing_score }}%
                                @if ($test->time_limit_minutes)
                                    • Time Limit: {{ $test->time_limit_minutes }} mins
                                @endif
                            </p>
                        </div>
                        <div>
                            <x-filament::button wire:click="startAssessment({{ $test->id }})">
                                Launch Assessment
                            </x-filament::button>
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    @else
        <form wire:submit.prevent="submitAssessment" class="space-y-6">
            @foreach ($presentedQuestions as $qIndex => $question)
                <x-filament::section>
                    <div class="space-y-3">
                        <div class="font-medium">
                            {{ $qIndex + 1 }}. {{ $question['prompt'] }}
                        </div>

                        @if (! empty($question['media_entry']))
                            <div class="rounded border border-gray-200 bg-gray-50 p-2 text-xs font-mono text-gray-600 dark:border-gray-700 dark:bg-gray-800">
                                Media Ref: {{ $question['media_entry'] }}
                            </div>
                        @endif

                        <div class="space-y-2">
                            @foreach ($question['options'] as $option)
                                <label class="flex items-center gap-2 text-sm">
                                    <input
                                        type="{{ $assessmentType === 'multi_select' ? 'checkbox' : 'radio' }}"
                                        name="question_{{ $question['question_key'] }}"
                                        value="{{ $option['option_key'] }}"
                                        wire:model="answers.{{ $question['question_key'] }}"
                                        class="text-primary-600 focus:ring-primary-500"
                                    />
                                    <span>{{ $option['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </x-filament::section>
            @endforeach

            <div class="flex justify-end gap-3">
                <x-filament::button type="submit" color="success">
                    Submit Assessment
                </x-filament::button>
            </div>
        </form>
    @endif
</x-filament-panels::page>
