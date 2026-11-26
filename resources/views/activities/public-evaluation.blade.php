@extends('layouts.public')

@section('title', 'Activity Evaluation - SmartCEMES')

@section('content')
    <div x-data="activityEvaluationForm(@js($config))" x-cloak class="space-y-4">

        {{-- Context: locked by the link, so the respondent cannot change it. --}}
        <div class="sc-card p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-lnu-700">Training Activity Evaluation Form</p>
                    <h1 class="mt-1.5 text-[19px] font-extrabold leading-tight tracking-tight text-charcoal">{{ $activity->title }}</h1>
                    <p class="mt-1 text-[11.5px] font-medium text-gray-500">
                        {{ $activity->planned_start_date->format('F j, Y') }}@if ($activity->venue) &middot; {{ $activity->venue }}@endif
                    </p>
                    <p class="mt-0.5 text-[10.5px] font-medium text-gray-400">{{ $project->code }} &middot; {{ $project->title }}</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                    <span class="badge badge-blue">~3 min</span>
                    <span class="badge badge-gray">Anonymous</span>
                </div>
            </div>
        </div>

        {{-- Closed between opening the page and pressing send. --}}
        <div x-show="closed" class="sc-card p-7 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                <x-sc.icon name="clock" class="h-7 w-7" />
            </span>
            <h2 class="mt-4 text-[19px] font-extrabold leading-tight tracking-tight">This link is no longer open</h2>
            <p class="mt-2 text-[13px] leading-relaxed text-gray-500" x-text="error || 'Please ask the CESO staff for a new link.'"></p>
        </div>

        {{-- Thank you. --}}
        <div x-show="submitted" class="sc-card p-7 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                <x-sc.icon name="check" class="h-7 w-7" />
            </span>
            <h2 class="mt-4 text-[19px] font-extrabold leading-tight tracking-tight">Thank you</h2>
            <p class="mt-2 text-[13px] leading-relaxed text-gray-500">
                Your answer was recorded anonymously. You can close this page.
            </p>
            <p x-show="reference" class="mt-3 text-[10.5px] font-semibold uppercase tracking-wide text-gray-300">
                Reference <span x-text="reference"></span>
            </p>
        </div>

        {{-- The form. --}}
        <form x-show="!submitted && !closed" x-on:submit.prevent="submit()" novalidate class="space-y-4">
            {{-- Bot trap: no person can see or reach this. --}}
            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" tabindex="-1" autocomplete="off" x-model="honeypot"></label>
            </div>

            {{-- 1. Quality of the activity ------------------------------------ --}}
            <div class="sc-card p-5 sm:p-6">
                <h2 class="text-[15px] font-extrabold tracking-tight text-charcoal">
                    How satisfied were you with this activity?
                </h2>
                <p class="mt-1 text-[11.5px] leading-relaxed text-gray-500">
                    Rate the quality of the following. Use the five-point scale below.
                </p>

                <div class="mt-4 space-y-3">
                    <template x-for="(row, index) in delivery" :key="'delivery-' + index">
                        <div class="rounded-xl border border-gray-100 p-3">
                            <div class="grid gap-2 sm:grid-cols-2">
                                <input type="text" x-model="row.topic" maxlength="255"
                                       class="input !py-2 !text-[12px]"
                                       placeholder="Topic (optional)">
                                <input type="text" x-model="row.speaker" maxlength="255"
                                       class="input !py-2 !text-[12px]"
                                       placeholder="Speaker (optional)">
                            </div>
                            <p class="mt-2 text-[10px] font-bold uppercase tracking-wide text-gray-400">
                                Delivery of topic contents by resource person
                            </p>
                            <div class="mt-1 grid grid-cols-5 gap-1">
                                <template x-for="score in 5" :key="'delivery-' + index + '-' + score">
                                    <button type="button" x-on:click="rateDelivery(index, score)"
                                            x-bind:aria-pressed="isDeliverySelected(index, score)"
                                            class="flex flex-col items-center rounded-lg border px-1 py-1.5 transition"
                                            x-bind:class="isDeliverySelected(index, score)
                                                ? 'border-lnu-700 bg-lnu-700 text-white shadow-sm'
                                                : 'border-gray-200 bg-white text-charcoal hover:border-lnu-300 hover:bg-lnu-50'">
                                        <span class="text-[13px] font-extrabold leading-none" x-text="score"></span>
                                        <span class="mt-0.5 text-[8px] font-bold uppercase tracking-wide"
                                              x-bind:class="isDeliverySelected(index, score) ? 'text-white/75' : 'text-gray-400'"
                                              x-text="qualityLabels[score]"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="mt-4 space-y-2">
                    <template x-for="item in baseRatings" :key="item.key">
                        <div class="rounded-lg border border-gray-100 px-3 py-2.5">
                            <p class="text-[12px] font-semibold text-charcoal" x-text="item.label"></p>
                            <div class="mt-1.5 grid grid-cols-5 gap-1">
                                <template x-for="score in 5" :key="item.key + '-' + score">
                                    <button type="button" x-on:click="rateBase(item.key, score)"
                                            x-bind:aria-pressed="isBaseSelected(item.key, score)"
                                            class="flex flex-col items-center rounded-lg border px-1 py-1.5 transition"
                                            x-bind:class="isBaseSelected(item.key, score)
                                                ? 'border-lnu-700 bg-lnu-700 text-white shadow-sm'
                                                : 'border-gray-200 bg-white text-charcoal hover:border-lnu-300 hover:bg-lnu-50'">
                                        <span class="text-[13px] font-extrabold leading-none" x-text="score"></span>
                                        <span class="mt-0.5 text-[8px] font-bold uppercase tracking-wide"
                                              x-bind:class="isBaseSelected(item.key, score) ? 'text-white/75' : 'text-gray-400'"
                                              x-text="qualityLabels[score]"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- 2. Before and after ------------------------------------------ --}}
            <div class="sc-card p-5 sm:p-6">
                <h2 class="text-[15px] font-extrabold tracking-tight text-charcoal">
                    Before and after this activity
                </h2>
                <p class="mt-1 text-[11.5px] leading-relaxed text-gray-500">
                    Think about what you already knew and what you learned. Rate yourself before and after.
                </p>
                <p class="mt-2 text-[10.5px] leading-relaxed text-gray-400">
                    1 = No knowledge or skills · 2 = A little · 3 = Some · 4 = A lot · 5 = Excellent
                </p>

                <div class="mt-3 space-y-3">
                    <template x-for="(row, index) in beforeAfter" :key="'ba-' + index">
                        <div class="rounded-xl border border-gray-100 p-3">
                            <input type="text" x-model="row.topic" maxlength="255"
                                   class="input !py-2 !text-[12px]"
                                   placeholder="Topic area (optional)">
                            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Before</p>
                                    <div class="mt-1 grid grid-cols-5 gap-1">
                                        <template x-for="score in 5" :key="'before-' + index + '-' + score">
                                            <button type="button" x-on:click="rateBeforeAfter(index, 'before', score)"
                                                    class="rounded-lg border py-1.5 text-[12px] font-extrabold transition"
                                                    x-bind:class="isBeforeAfterSelected(index, 'before', score)
                                                        ? 'border-lnu-700 bg-lnu-700 text-white'
                                                        : 'border-gray-200 bg-white text-charcoal hover:border-lnu-300'"
                                                    x-text="score"></button>
                                        </template>
                                    </div>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">After</p>
                                    <div class="mt-1 grid grid-cols-5 gap-1">
                                        <template x-for="score in 5" :key="'after-' + index + '-' + score">
                                            <button type="button" x-on:click="rateBeforeAfter(index, 'after', score)"
                                                    class="rounded-lg border py-1.5 text-[12px] font-extrabold transition"
                                                    x-bind:class="isBeforeAfterSelected(index, 'after', score)
                                                        ? 'border-lnu-700 bg-lnu-700 text-white'
                                                        : 'border-gray-200 bg-white text-charcoal hover:border-lnu-300'"
                                                    x-text="score"></button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- 3. More information ----------------------------------------- --}}
            <div class="sc-card p-5 sm:p-6">
                <label for="evaluation-more-topics" class="text-[15px] font-extrabold tracking-tight text-charcoal">
                    What topic areas related to extension would you like more information on?
                    <span class="text-[11px] font-semibold text-gray-400">(optional)</span>
                </label>
                <textarea id="evaluation-more-topics" rows="3" x-model="moreTopics" maxlength="1000"
                          class="input mt-3 resize-none"
                          placeholder="Your answer (optional)"></textarea>
            </div>

            {{-- 4. Comments -------------------------------------------------- --}}
            <div class="sc-card p-5 sm:p-6">
                <label for="evaluation-comments" class="text-[15px] font-extrabold tracking-tight text-charcoal">
                    Any other comments or suggestions? <span class="text-[11px] font-semibold text-gray-400">(optional)</span>
                </label>
                <p class="mt-1 text-[11.5px] leading-relaxed text-gray-500">
                    What worked well, what could be better, or what you would like next.
                </p>
                <textarea id="evaluation-comments" rows="4" x-model="comments"
                          x-bind:maxlength="maxComments"
                          class="input mt-3 resize-none"
                          placeholder="Your comment (optional)"></textarea>
                <p class="mt-1 text-right text-[10.5px] font-medium text-gray-400">
                    <span x-text="remaining"></span> characters left
                </p>
            </div>

            <div x-show="error" x-text="error"
                 class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[12px] font-semibold text-red-700"></div>

            <button type="submit" x-bind:disabled="submitting"
                    class="btn btn-primary w-full !py-3 text-[13px] disabled:opacity-60">
                <span x-show="!submitting" class="inline-flex items-center gap-1.5">
                    <x-sc.icon name="check" class="h-4 w-4" /> Send evaluation
                </span>
                <span x-show="submitting">Sending…</span>
            </button>

            <p class="pb-2 text-center text-[10.5px] leading-relaxed text-gray-400">
                Your answer is anonymous. It is not linked to your name or household.
            </p>
        </form>
    </div>
@endsection
