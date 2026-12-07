<?php

namespace App\Livewire;

use App\Models\Post;
use Livewire\Component;
use Livewire\WithPagination;

class BlogIndex extends Component
{
    use WithPagination;

    public string $category = '';
    public string $access = 'all'; // all | free | premium
    public string $search = '';

    public function setCategory(string $category): void
    {
        $this->category = $this->category === $category ? '' : $category;
        $this->resetPage();
    }

    public function setAccess(string $access): void
    {
        $this->access = $access;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $categories = Post::published()
            ->select('category')
            ->distinct()
            ->pluck('category');

        $posts = Post::published()
            ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
            ->when($this->access === 'free', fn ($q) => $q->where('is_premium', false))
            ->when($this->access === 'premium', fn ($q) => $q->where('is_premium', true))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('excerpt', 'like', $term));
            })
            ->latest('published_at')
            ->paginate(6);

        return view('livewire.blog-index', compact('posts', 'categories'));
    }
}
