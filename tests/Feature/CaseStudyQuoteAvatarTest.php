<?php

namespace Tests\Feature;

use App\Models\CaseStudy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CaseStudyQuoteAvatarTest extends TestCase
{
    use DatabaseTransactions;

    public function test_legacy_jpeg_quote_avatar_uses_the_available_webp_asset(): void
    {
        $caseStudy = CaseStudy::published()->whereNotNull('quote_text')->firstOrFail();
        $caseStudy->forceFill(['quote_avatar' => 'images/people/arole-fogue.jpeg'])->save();

        $this->get(route('case-studies.show', $caseStudy))
            ->assertOk()
            ->assertSee('src="'.asset('images/people/arole-fogue.webp').'"', escape: false)
            ->assertDontSee('images/people/arole-fogue.jpeg');
    }
}
