<?php

namespace App\Controller;

// Static content pages. Keep each page's copy here so the markup stays presentation-only.
final class PageController
{
    // Newsroom: cinema updates kept together in this removable content module.
    public function news(): array
    {
        $stories = [
            [
                'issue' => '02',
                'category' => 'ADAPTATION WATCH',
                'title' => 'Blocks, mobs & a mountain of popcorn',
                'summary' => 'Minecraft on the big screen: build your snack tower before the opening credits.',
            ],
            [
                'issue' => '01',
                'category' => 'ARCADE HOT TAKE',
                'title' => 'Sonic movies are a speedrun',
                'summary' => 'Blink during the action and you might miss a gag. Hydrate accordingly.',
            ],
            [
                'issue' => '00',
                'category' => 'NO-SPOILER CLUB',
                'title' => 'The post-credits seat shuffle',
                'summary' => 'Stay for the credits, trade your favorite Easter eggs, and save the spoilers for the lobby.',
            ],
        ];

        return ['pageTitle' => 'News', 'stories' => $stories];
    }

    // Answers to common questions about the currently implemented booking flow.
    public function faq(): array
    {
        $questions = [
            [
                'question' => 'How do I book a movie?',
                'answer' => 'Choose a film, select an upcoming showtime, then pick your seats. You need to be signed in to confirm a booking.',
            ],
            [
                'question' => 'Can I book seats for friends?',
                'answer' => 'Yes. Select up to eight available seats for the same showtime in one booking.',
            ],
            [
                'question' => 'Where can I find my tickets?',
                'answer' => 'Open My Account after signing in. Your tickets are listed there, and the most recent booking is highlighted.',
            ],
            [
                'question' => 'Do account levels affect ticket prices?',
                'answer' => 'Yes. The booking page shows your current level discount and the price before you confirm your seats.',
            ],
            [
                'question' => 'How can I ask for help?',
                'answer' => 'Use the Contact page to send a message to the cinema team.',
            ],
        ];

        return ['pageTitle' => 'FAQ', 'questions' => $questions];
    }
}
