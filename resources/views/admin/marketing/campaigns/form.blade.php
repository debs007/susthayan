@php
    $editing = $campaign->exists;
    $areasText = old('areas_text', collect($campaign->areas ?? [])->pluck('value')->implode(', '));
    // Pre-tick the platforms that are connected and ready.
    $readyPlatforms = array_keys(array_filter(['meta' => ! $ready['meta'], 'google' => ! $ready['google']]));
    $initial = [
        'platforms' => old('platforms', $editing ? [$campaign->platform] : ($readyPlatforms ?: ['meta'])),
        'categoryId' => (string) old('category_id', $campaign->category_id ?? ''),
        'name' => old('name', $campaign->name ?? ''),
        'headline' => old('headline', $campaign->headline ?? ''),
        'primaryText' => old('primary_text', $campaign->primary_text ?? ''),
        'description' => old('description', $campaign->description ?? ''),
        'headlinesText' => old('headlines_text', implode("\n", $campaign->headlines ?? [])),
        'descriptionsText' => old('descriptions_text', implode("\n", $campaign->descriptions ?? [])),
        'keywordsText' => old('keywords_text', implode("\n", $campaign->keywords ?? [])),
        'areasText' => $areasText,
        'budget' => (string) old('daily_budget', $campaign->daily_budget ?? 500),
        'landing' => old('landing_url', $campaign->landing_url ?? ''),
        'image' => $campaign->imageUrl(),
    ];
    $domain = parse_url(config('app.url') ?: request()->getSchemeAndHttpHost(), PHP_URL_HOST) ?: request()->getHost();
@endphp

<x-layouts.app :title="$editing ? 'Edit campaign' : 'New campaign'">
    <script>
        function campaignForm(config) {
            return {
                ...config.initial,
                categories: config.categories,
                touched: {},
                get category() { return this.categories.find(c => String(c.id) === String(this.categoryId)) || null; },
                has(p) { return this.platforms.includes(p); },
                lines(text) { return (text || '').split(/\r?\n/).map(l => l.trim()).filter(Boolean); },
                get headlineList() { return this.lines(this.headlinesText); },
                get descriptionList() { return this.lines(this.descriptionsText); },
                get areaList() { return (this.areasText || '').split(/[\n,;]+/).map(a => a.trim()).filter(Boolean); },
                hasArea(pin) { return this.areaList.includes(pin); },
                toggleArea(pin) {
                    const list = this.areaList;
                    this.areasText = (list.includes(pin) ? list.filter(a => a !== pin) : [...list, pin]).join(', ');
                },
                pickCategory() {
                    const c = this.category;
                    if (!c) return;
                    const month = new Date().toLocaleString('en-IN', { month: 'short', year: 'numeric' });
                    if (!this.touched.name) this.name = c.name + ' - ' + month;
                    if (!this.touched.keywords) this.keywordsText = c.keywords.join('\n');
                    if (!this.touched.headlines) this.headlinesText = c.headlines.join('\n');
                    if (!this.touched.descriptions) this.descriptionsText = c.descriptions.join('\n');
                    if (!this.touched.landing) this.landing = c.landing;
                    if (!this.touched.headline) this.headline = ('Order ' + c.name + ' online').slice(0, 40);
                    if (!this.touched.primaryText) this.primaryText = 'Genuine ' + c.name.toLowerCase() + ' products from ' + config.brand + ', delivered to your door. Order online in a few taps.';
                },
                previewImage(event) {
                    const file = event.target.files[0];
                    if (file) this.image = URL.createObjectURL(file);
                },
                tooLong(list, max) { return list.filter(l => l.length > max).length; },
            };
        }
    </script>

    <div x-data="campaignForm({ initial: @js($initial), categories: @js($categories), brand: @js(config('app.name', 'Susthayan')) })">
        <x-portal.page-header
            :title="$editing ? 'Edit draft campaign' : 'New ad campaign'"
            highlight="campaign"
            subtitle="Pick what to promote and where. It's created paused, so you can check it before any money is spent."
        >
            <x-slot:actions>
                <a href="{{ route('admin.marketing.campaigns.index') }}" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary-700">All campaigns</a>
            </x-slot:actions>
        </x-portal.page-header>

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">
                <p class="font-semibold">Please fix these:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $editing ? route('admin.marketing.campaigns.update', $campaign) : route('admin.marketing.campaigns.store') }}" enctype="multipart/form-data" class="grid items-start gap-6 xl:grid-cols-5">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="space-y-6 xl:col-span-3">
                {{-- Where --}}
                <section class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">1 · Where to advertise</h3>
                    @if (! $editing)
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach (\App\Models\AdCampaign::PLATFORMS as $key => $label)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition" :class="has('{{ $key }}') ? 'border-primary-400 bg-primary-50/60' : 'border-border bg-white/60'">
                                    <input type="checkbox" name="platforms[]" value="{{ $key }}" x-model="platforms" class="mt-1 rounded border-border text-primary-600">
                                    <span>
                                        <span class="block text-sm font-semibold">{{ $label }}</span>
                                        <span class="block text-xs text-ink-muted">{{ $key === 'meta' ? 'Image ad in feeds, shown to people in your areas.' : 'Text ad on Google when people in your areas search.' }}</span>
                                        @if ($ready[$key])
                                            <span class="mt-1 block text-[11px] font-semibold text-honey-600">{{ $ready[$key] }}</span>
                                        @elseif (! $certified[$key])
                                            <span class="mt-1 block text-[11px] text-ink-muted">Pharmacy certification not confirmed - ads may be rejected.</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-sm">{{ $campaign->platformLabel() }}</p>
                    @endif

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-category">What to promote</label>
                            <select id="c-category" name="category_id" x-model="categoryId" @change="categoryId = $event.target.value; pickCategory()" required class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm">
                                <option value="">Choose a category…</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category['id'] }}">{{ $category['name'] }} · {{ $category['otcCount'] }} OTC {{ Str::plural('product', $category['otcCount']) }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[11px] text-ink-muted">Only categories with over-the-counter products are listed - prescription medicines can't be advertised. The ad links to that category with prescription items hidden.</p>
                            <p class="mt-1 text-xs" x-show="category" x-cloak>Best sellers: <span class="text-ink-muted" x-text="category ? category.topProducts.join(', ') : ''"></span></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-areas">Areas - pincodes or cities</label>
                            <textarea id="c-areas" name="areas_text" x-model="areasText" rows="2" required class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 font-code text-xs" placeholder="700091, 700064, Howrah"></textarea>
                            @if ($areas->isNotEmpty())
                                <p class="mb-1.5 mt-2 text-[11px] text-ink-muted">Areas that ordered most in the last 90 days - tap to add:</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($areas as $area)
                                        <button type="button" @click="toggleArea(@js($area['pincode']))" :class="hasArea(@js($area['pincode'])) ? 'border-primary-500 bg-primary-500 text-white' : 'border-border bg-white/70 text-ink hover:border-primary-300'" class="rounded-full border px-2.5 py-1 text-[11px] font-medium transition">
                                            {{ $area['pincode'] }} <span class="opacity-70">{{ $area['city'] }} · {{ $area['orders'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                            <p class="mt-1.5 text-[11px] text-ink-muted"><span x-text="areaList.length"></span> selected. If a platform doesn't recognise a pincode, the ad uses its city instead - you'll see exactly what was matched before going live.</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-budget">Daily budget (₹)</label>
                            <input id="c-budget" type="number" name="daily_budget" x-model="budget" min="100" step="50" required class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm">
                            <p class="mt-1 text-[11px] text-ink-muted">Per platform, per day. About ₹<span x-text="Math.round((budget || 0) * 30.4).toLocaleString('en-IN')"></span> a month.</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-start">Start</label>
                                <input id="c-start" type="date" name="starts_on" value="{{ old('starts_on', optional($campaign->starts_on)->toDateString() ?? today()->toDateString()) }}" min="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-border bg-white/80 px-2 py-2 text-sm">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-end">End <span class="opacity-70">(optional)</span></label>
                                <input id="c-end" type="date" name="ends_on" value="{{ old('ends_on', optional($campaign->ends_on)->toDateString()) }}" min="{{ today()->toDateString() }}" class="w-full rounded-lg border border-border bg-white/80 px-2 py-2 text-sm">
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-name">Campaign name <span class="opacity-70">(only you see this)</span></label>
                            <input id="c-name" name="name" x-model="name" @input="touched.name = true" maxlength="120" required class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-landing">Link the ad opens</label>
                            <input id="c-landing" name="landing_url" x-model="landing" @input="touched.landing = true" required class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 font-code text-xs">
                            <p class="mt-1 text-[11px] text-ink-muted">A page on your website. Tracking tags are added automatically, so orders from this ad show up on the campaign.</p>
                        </div>
                    </div>
                </section>

                {{-- Facebook creative --}}
                <section class="rounded-xl border border-border bg-canvas-raised p-5" x-show="has('meta')" x-cloak>
                    <h3 class="font-display text-base font-semibold">2 · Facebook &amp; Instagram ad</h3>
                    <div class="mt-4 grid gap-4">
                        <div>
                            <label class="mb-1 flex justify-between text-xs font-medium text-ink-muted" for="c-primary"><span>Main text</span><span x-text="(primaryText || '').length + '/600'"></span></label>
                            <textarea id="c-primary" name="primary_text" x-model="primaryText" @input="touched.primaryText = true" rows="3" maxlength="600" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm"></textarea>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 flex justify-between text-xs font-medium text-ink-muted" for="c-headline"><span>Headline</span><span x-text="(headline || '').length + '/40'"></span></label>
                                <input id="c-headline" name="headline" x-model="headline" @input="touched.headline = true" maxlength="40" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="mb-1 flex justify-between text-xs font-medium text-ink-muted" for="c-desc"><span>Small text under headline <span class="opacity-70">(optional)</span></span><span x-text="(description || '').length + '/60'"></span></label>
                                <input id="c-desc" name="description" x-model="description" maxlength="60" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-muted" for="c-image">Image</label>
                            <input id="c-image" type="file" name="image" accept="image/jpeg,image/png" @change="previewImage($event)" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-primary-700">
                            <p class="mt-1 text-[11px] text-ink-muted">Square JPG or PNG, 1080×1080 works best. Your own product photos - no before/after pictures or claims about curing conditions.</p>
                        </div>
                    </div>
                </section>

                {{-- Google creative --}}
                <section class="rounded-xl border border-border bg-canvas-raised p-5" x-show="has('google')" x-cloak>
                    <h3 class="font-display text-base font-semibold">3 · Google search ad</h3>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 flex justify-between text-xs font-medium text-ink-muted" for="c-headlines"><span>Headlines - one per line (3-15)</span><span :class="tooLong(headlineList, 30) && 'font-semibold text-danger-600'" x-text="headlineList.length + ' · max 30 chars'"></span></label>
                            <textarea id="c-headlines" name="headlines_text" x-model="headlinesText" @input="touched.headlines = true" rows="7" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm"></textarea>
                            <p class="mt-1 text-[11px] text-danger-600" x-show="tooLong(headlineList, 30)" x-cloak><span x-text="tooLong(headlineList, 30)"></span> headline(s) over 30 characters.</p>
                        </div>
                        <div>
                            <label class="mb-1 flex justify-between text-xs font-medium text-ink-muted" for="c-descriptions"><span>Descriptions - one per line (2-4)</span><span :class="tooLong(descriptionList, 90) && 'font-semibold text-danger-600'" x-text="descriptionList.length + ' · max 90 chars'"></span></label>
                            <textarea id="c-descriptions" name="descriptions_text" x-model="descriptionsText" @input="touched.descriptions = true" rows="4" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm"></textarea>
                            <label class="mb-1 mt-3 block text-xs font-medium text-ink-muted" for="c-keywords">Keywords - one per line</label>
                            <textarea id="c-keywords" name="keywords_text" x-model="keywordsText" @input="touched.keywords = true" rows="5" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 font-code text-xs"></textarea>
                            <p class="mt-1 text-[11px] text-ink-muted">Suggested from your best sellers{{ \App\Models\MarketingConnection::peek('google')?->setting('search_console_site') ? ' and what people searched to find your site' : '' }}. Matched as phrases.</p>
                        </div>
                    </div>
                </section>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" name="action" value="launch" class="rounded-lg bg-primary-500 px-5 py-2.5 text-sm font-semibold text-white">Create paused on <span x-text="platforms.length === 2 ? 'both' : (has('google') ? 'Google' : 'Facebook')"></span></button>
                    <button type="submit" name="action" value="draft" class="rounded-lg border border-border px-4 py-2.5 text-sm font-semibold text-primary-700">Save as draft</button>
                    <p class="text-xs text-ink-muted">Nothing is spent until you press "Go live" on the campaign.</p>
                </div>
            </div>

            {{-- Previews --}}
            <aside class="space-y-6 xl:sticky xl:top-6 xl:col-span-2">
                <div x-show="has('meta')" x-cloak class="rounded-xl border border-border bg-canvas-raised p-4">
                    <p class="mb-3 text-[10.5px] font-semibold uppercase tracking-[0.14em] text-ink-muted">Preview · feed</p>
                    <div class="overflow-hidden rounded-xl border border-black/10 bg-white text-[13px] shadow-sm">
                        <div class="flex items-center gap-2 px-3 py-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-500 text-xs font-bold text-white">{{ mb_substr($pageName, 0, 1) }}</span>
                            <div class="leading-tight"><p class="font-semibold">{{ $pageName }}</p><p class="text-[11px] text-ink-muted">Sponsored</p></div>
                        </div>
                        <p class="whitespace-pre-line px-3 pb-2.5" x-text="primaryText || 'Your main text appears here.'"></p>
                        <div class="aspect-square bg-primary-50">
                            <template x-if="image"><img :src="image" alt="" class="h-full w-full object-cover"></template>
                            <div x-show="!image" class="flex h-full items-center justify-center text-xs text-ink-muted">Image</div>
                        </div>
                        <div class="flex items-center justify-between gap-3 bg-[#f0f2f5] px-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-[11px] uppercase text-ink-muted">{{ $domain }}</p>
                                <p class="truncate font-semibold" x-text="headline || 'Headline'"></p>
                                <p class="truncate text-[12px] text-ink-muted" x-text="description"></p>
                            </div>
                            <span class="whitespace-nowrap rounded-md bg-black/10 px-3 py-1.5 text-xs font-semibold">Shop now</span>
                        </div>
                    </div>
                </div>

                <div x-show="has('google')" x-cloak class="rounded-xl border border-border bg-canvas-raised p-4">
                    <p class="mb-3 text-[10.5px] font-semibold uppercase tracking-[0.14em] text-ink-muted">Preview · search result</p>
                    <div class="rounded-xl border border-black/10 bg-white p-4 text-[13px] shadow-sm">
                        <p class="text-[12px]"><b>Sponsored</b> · <span class="text-ink-muted">{{ $domain }}</span></p>
                        <p class="mt-1 text-[17px] leading-snug text-[#1a0dab]" x-text="headlineList.slice(0, 3).join(' | ') || 'Headline 1 | Headline 2 | Headline 3'"></p>
                        <p class="mt-1 text-ink-muted" x-text="descriptionList.slice(0, 2).join(' ') || 'Your descriptions appear here.'"></p>
                    </div>
                    <p class="mt-2 text-[11px] text-ink-muted">Google mixes your headlines and descriptions to find what works best.</p>
                </div>

                <div class="rounded-xl border border-border bg-white/60 p-4 text-xs text-ink-muted">
                    <p class="font-semibold text-ink">Keep ads approvable</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-4">
                        <li>No prescription medicine names (we check for you).</li>
                        <li>No promises to cure or treat conditions, and no before/after images.</li>
                        <li>Don't mention a person's health ("Are you diabetic?").</li>
                        <li>Ads are shown to adults (18+) only.</li>
                    </ul>
                </div>
            </aside>
        </form>
    </div>
</x-layouts.app>
