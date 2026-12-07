<div class="flex flex-col gap-8">
    {{-- Top Course Bar --}}
    <div class="rounded-[28px] bg-[#0d1118] text-white p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-xl">
        <div>
            <a href="{{ route('member.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-white/70 hover:text-white transition-colors">
                ← Retour à mon espace
            </a>
            <h1 class="mt-2.5 text-xl sm:text-3xl font-semibold tracking-[-0.03em]">{{ $course->title }}</h1>
        </div>

        <div class="lg:w-72 shrink-0">
            <div class="flex items-center justify-between text-xs mb-2">
                <span class="text-white/70">Votre progression</span>
                <span class="font-semibold text-[#60a5fa]">{{ $completedCount }}/{{ $totalCount }} · {{ $progressPercent }}%</span>
            </div>
            <div class="h-2.5 rounded-full bg-white/10 overflow-hidden">
                <div class="h-full rounded-full bg-[#2563eb] transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Main Lesson Content (8 cols) --}}
        <div class="lg:col-span-8 flex flex-col gap-8">
            @if ($activeLesson)
                <div class="rounded-[30px] bg-[#f7f7ed] border border-black/[0.06] p-3.5">
                    <div class="rounded-[24px] bg-white border border-black/[0.04] p-6 sm:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="px-3 py-1 rounded-full bg-[#2563eb]/10 text-[#2563eb] text-xs font-semibold">
                                {{ $activeLesson->module_title }}
                            </span>
                            @if ($activeLesson->duration_minutes > 0)
                                <span class="text-xs text-[#737373]">Durée estimée : {{ $activeLesson->duration_minutes }} min</span>
                            @endif
                        </div>

                        <h2 class="mt-4 text-2xl sm:text-3xl font-semibold tracking-[-0.03em] text-[#0d1118]">
                            {{ $activeLesson->title }}
                        </h2>

                        {{-- Video Player --}}
                        @if ($embedUrl)
                            <div class="mt-6 aspect-video rounded-2xl overflow-hidden bg-[#0d1118] shadow-md">
                                <iframe src="{{ $embedUrl }}" class="w-full h-full" frameborder="0" allowfullscreen allow="autoplay; fullscreen; picture-in-picture"></iframe>
                            </div>
                        @else
                            <div class="mt-6 rounded-2xl bg-[#0d1118] text-white/75 p-8 text-center">
                                <p class="text-sm font-semibold text-white">Support vidéo à venir ou leçon au format guide écrit</p>
                                <p class="mt-1 text-xs text-white/60">Ajoutez une URL vidéo (Vimeo, Bunny Stream, YouTube non répertorié) depuis le Back-Office Filament pour l’afficher ici.</p>
                            </div>
                        @endif

                        {{-- Markdown Notes of the Lesson --}}
                        @if (filled($activeLesson->content_markdown))
                            <div class="mt-8 pt-6 border-t border-black/[0.06] article-prose">
                                {!! $activeLesson->renderedHtml() !!}
                            </div>
                        @endif

                        {{-- Lesson Resources --}}
                        @if (! empty($activeLesson->resources))
                            <div class="mt-8 pt-6 border-t border-black/[0.06]">
                                <h3 class="text-sm font-semibold text-[#0d1118] mb-3">Supports de cette leçon</h3>
                                <div class="flex flex-wrap gap-2.5">
                                    @foreach ($activeLesson->resources as $res)
                                        @php
                                            $href = ! empty($res['url'])
                                                ? $res['url']
                                                : (! empty($res['file_path'])
                                                    ? route('member.courses.lessons.resources.download', [
                                                        'course' => $course,
                                                        'lesson' => $activeLesson,
                                                        'resourceIndex' => $loop->index,
                                                    ])
                                                    : '#');
                                        @endphp
                                        <a href="{{ $href }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#f7f7ed] hover:bg-[#2563eb] hover:text-white border border-black/[0.08] text-xs font-semibold text-[#0d1118] transition-colors">
                                            <span>↓ {{ $res['label'] ?? 'Télécharger' }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Completion Actions --}}
                        @php $isCompleted = in_array($activeLesson->id, $completedLessonIds, true); @endphp
                        <div class="mt-8 pt-6 border-t border-black/[0.06] flex flex-wrap items-center justify-between gap-3">
                            <button type="button" wire:click="toggleComplete({{ $activeLesson->id }})"
                                    class="px-5 py-3 rounded-full text-xs font-semibold transition-colors cursor-pointer {{ $isCompleted ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-[#f7f7ed] text-[#0d1118] hover:bg-black/10' }}">
                                {{ $isCompleted ? '✓ Leçon terminée (annuler)' : 'Marquer comme terminée' }}
                            </button>

                            <button type="button" wire:click="completeAndNext"
                                    class="px-6 py-3 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors cursor-pointer">
                                Valider &amp; leçon suivante →
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Global Course Resources & Trainer Notes --}}
                @if (! empty($course->resources) || filled($course->course_notes_markdown))
                    <div class="rounded-[30px] bg-white border border-black/[0.06] p-6 sm:p-8 space-y-6">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Boîte à outils du cours</span>
                            <h3 class="mt-1 text-xl font-semibold text-[#0d1118]">Supports globaux &amp; Notes du formateur</h3>
                        </div>

                        @if (! empty($course->resources))
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($course->resources as $res)
                                    @php
                                        $href = ! empty($res['url'])
                                            ? $res['url']
                                            : (! empty($res['file_path'])
                                                ? route('member.courses.resources.download', [
                                                    'course' => $course,
                                                    'resourceIndex' => $loop->index,
                                                ])
                                                : '#');
                                    @endphp
                                    <a href="{{ $href }}" target="_blank" rel="noopener"
                                       class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-[#f7f7ed] hover:bg-[#0d1118] hover:text-white border border-black/[0.06] transition-colors group">
                                        <div>
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#2563eb] group-hover:text-[#60a5fa]">{{ $res['type'] ?? 'Support' }}</span>
                                            <p class="text-sm font-semibold mt-0.5">{{ $res['label'] ?? 'Télécharger le support' }}</p>
                                        </div>
                                        <span class="text-sm font-bold">↓</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if (filled($course->course_notes_markdown))
                            <div class="pt-4 border-t border-black/[0.06] article-prose">
                                {!! $course->renderedNotesHtml() !!}
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Student Personal Notes --}}
                <div class="rounded-[30px] bg-white border border-black/[0.06] p-6 sm:p-8">
                    <div class="flex items-center justify-between gap-4 mb-3">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-[0.16em] text-[#737373]">Bloc-notes privé</span>
                            <h3 class="mt-0.5 text-lg font-semibold text-[#0d1118]">Mes notes sur cette leçon</h3>
                        </div>
                        @if ($notesSaved)
                            <span class="text-xs font-semibold text-emerald-600">✓ Notes enregistrées</span>
                        @endif
                    </div>

                    <textarea wire:model="personalNotes" rows="3"
                              placeholder="Notez vos idées clés, actions à appliquer ou questions à poser dans le groupe WhatsApp…"
                              class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"></textarea>

                    <div class="mt-3 flex justify-end">
                        <button type="button" wire:click="savePersonalNotes"
                                class="px-5 py-2.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-xs font-semibold transition-colors cursor-pointer">
                            Enregistrer mes notes
                        </button>
                    </div>
                </div>

                {{-- End-of-Course Review Box --}}
                <div class="rounded-[30px] bg-[#f7f7ed] border border-black/[0.06] p-3.5">
                    <div class="rounded-[24px] bg-white border border-black/[0.04] p-6 sm:p-8">
                        @if ($progressPercent >= 100)
                            <div class="mb-4 inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">
                                🎉 Bravo ! Vous avez terminé cette formation à 100 %
                            </div>
                        @endif

                        <span class="block text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Votre retour compte</span>
                        <h3 class="mt-1 text-xl font-semibold text-[#0d1118]">Laisser un avis sur cette formation</h3>
                        <p class="mt-1.5 text-xs sm:text-sm text-[#616161]">
                            Partagez ce qui vous a été le plus utile pour aider les prochains apprenants.
                        </p>

                        <form wire:submit="submitReview" class="mt-5 space-y-4">
                            <div>
                                <p class="text-xs font-semibold text-[#242424] mb-2">Votre note</p>
                                <div class="flex items-center gap-1.5">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <button type="button" wire:click="$set('reviewRating', {{ $star }})"
                                                class="text-2xl leading-none transition-transform hover:scale-110 cursor-pointer {{ $reviewRating >= $star ? 'text-amber-400' : 'text-black/15' }}"
                                                aria-label="{{ $star }} étoile(s)">
                                            ★
                                        </button>
                                    @endfor
                                    <span class="ml-2 text-xs font-semibold text-[#616161]">{{ $reviewRating }}/5</span>
                                </div>
                            </div>

                            <div>
                                <textarea wire:model="reviewComment" rows="3"
                                          placeholder="Qu’avez-vous pensé du contenu, de la pédagogie et des cas concrets ?"
                                          class="w-full rounded-2xl bg-[#f7f7ed] border border-black/[0.08] px-4 py-3 text-sm text-[#0d1118] focus:outline-none focus:border-[#2563eb] focus:bg-white transition-colors"></textarea>
                                @error('reviewComment')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <button type="submit" class="px-6 py-3 rounded-full bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-semibold transition-colors cursor-pointer">
                                    Publier mon avis
                                </button>
                                @if ($reviewSaved)
                                    <span class="text-xs font-semibold text-emerald-600">✓ Merci ! Votre avis a bien été enregistré.</span>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <div class="rounded-[28px] bg-white border border-black/[0.06] p-10 text-center">
                    <p class="text-sm text-[#616161]">Aucune leçon n’a encore été ajoutée à cette formation.</p>
                </div>
            @endif
        </div>

        {{-- Sidebar Curriculum (4 cols) --}}
        <aside class="lg:col-span-4 rounded-[30px] bg-[#f7f7ed] border border-black/[0.06] p-3.5 lg:sticky lg:top-24">
            <div class="rounded-[24px] bg-white border border-black/[0.04] p-5 space-y-5 max-h-[75vh] overflow-y-auto">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#2563eb]">Programme du cours</p>

                @foreach ($groupedModules as $moduleTitle => $moduleLessons)
                    <div>
                        <p class="text-xs font-bold text-[#0d1118] mb-2">{{ $moduleTitle }}</p>
                        <ul class="space-y-1.5">
                            @foreach ($moduleLessons as $lesson)
                                @php
                                    $isActive = $activeLesson && $activeLesson->id === $lesson->id;
                                    $done = in_array($lesson->id, $completedLessonIds, true);
                                @endphp
                                <li>
                                    <button type="button" wire:click="selectLesson({{ $lesson->id }})"
                                            class="w-full text-left px-3.5 py-2.5 rounded-2xl text-xs flex items-center justify-between gap-2.5 transition-colors cursor-pointer {{ $isActive ? 'bg-[#0d1118] text-white font-semibold' : 'bg-[#f7f7ed] hover:bg-black/[0.05] text-[#242424]' }}">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <span class="size-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 {{ $done ? 'bg-emerald-500 text-white' : ($isActive ? 'bg-[#2563eb] text-white' : 'bg-white text-[#737373] border border-black/10') }}">
                                                {{ $done ? '✓' : $loop->iteration }}
                                            </span>
                                            <span class="truncate">{{ $lesson->title }}</span>
                                        </span>
                                        @if ($lesson->duration_minutes > 0)
                                            <span class="text-[10px] shrink-0 {{ $isActive ? 'text-white/60' : 'text-[#737373]' }}">{{ $lesson->duration_minutes }}m</span>
                                        @endif
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </aside>
    </div>

    {{-- Community Reminder Banner (WhatsApp + Facebook, LinkedIn, YouTube, Instagram) --}}
    <x-community-banner />
</div>
