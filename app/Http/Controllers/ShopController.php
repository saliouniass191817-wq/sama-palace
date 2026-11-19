<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveShopRequest;
use App\Models\Shop;
use App\Support\PublicMedia;
use App\Support\VisitorTracker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class ShopController extends Controller
{
    public function index(Request $request, VisitorTracker $visitorTracker): View
    {
        $visitorTracker->record($request);

        $shops = Shop::query()
            ->withCount('products')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('home', compact('shops'));
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $shop = $user
            ->shop()
            ->withCount('products')
            ->first();

        $products = collect();

        if ($shop) {
            $products = $shop->products()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(12);
        }

        return view('shops.dashboard', compact('shop', 'products', 'user'));
    }

    public function create(Request $request): RedirectResponse|View
    {
        if ($request->user()->shop) {
            return redirect()->route('shops.edit')->with('success', __('messages.shop.already_owned'));
        }

        return view('shops.create');
    }

    public function store(SaveShopRequest $request): RedirectResponse
    {
        if ($request->user()->shop) {
            return redirect()->route('shops.edit');
        }

        $validated = $request->validated();
        $validated['user_id'] = $request->user()->id;

        while (true) {
            $slug = $this->uniqueSlug($validated['name']);
            $validated['slug'] = $slug;

            try {
                if ($request->hasFile('logo')) {
                    PublicMedia::storeAndPersist(
                        $request->file('logo'),
                        'shops',
                        'logo',
                        function (string $path) use ($validated) {
                            $validated['logo'] = $path;

                            return Shop::create($validated);
                        },
                    );
                } else {
                    Shop::create($validated);
                }

                break;
            } catch (UniqueConstraintViolationException $exception) {
                if (! Shop::where('slug', $slug)->exists()) {
                    throw $exception;
                }
            }
        }

        return redirect()->route('dashboard')->with('success', __('messages.shop.created'));
    }

    public function edit(Request $request): View
    {
        $shop = $request->user()->shop;
        abort_if(! $shop, 404);

        return view('shops.edit', compact('shop'));
    }

    public function update(SaveShopRequest $request): RedirectResponse
    {
        $shop = $request->user()->shop;
        abort_if(! $shop, 404);

        $validated = $request->validated();

        if ($request->hasFile('logo')) {
            PublicMedia::storeAndPersist(
                $request->file('logo'),
                'shops',
                'logo',
                function (string $path) use ($shop, $validated) {
                    $validated['logo'] = $path;

                    return $shop->update($validated);
                },
                $shop->logo,
            );
        } elseif (! $shop->update($validated)) {
            throw new RuntimeException(__('messages.shop.update_failed'));
        }

        return redirect()->route('dashboard')->with('success', __('messages.shop.updated'));
    }

    public function show(Request $request, VisitorTracker $visitorTracker, string $slug): View
    {
        $shop = Shop::where('slug', $slug)->firstOrFail();
        $visitorTracker->record($request, $shop);

        $products = $shop->products()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('shops.show', compact('shop', 'products'));
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'shop';
        $slug = $baseSlug;
        $counter = 2;

        while (Shop::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
