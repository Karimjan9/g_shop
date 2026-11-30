<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicSubmissionLocaleTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('localeMessages')]
    public function test_public_validation_and_submission_messages_follow_the_selected_language(string $locale, string $phoneError, string $colourError, string $customMessage, string $feedbackMessage): void
    {
        $this->withSession(['locale' => $locale]);

        $this->postJson('/orders', ['customer_name' => 'Ali', 'phone' => 'invalid', 'items' => []])
            ->assertUnprocessable()->assertJsonPath('errors.phone.0', $phoneError);
        $this->postJson('/custom-orders', ['customer_name' => 'Ali', 'phone' => '901234567', 'type' => 'consultation', 'color' => str_repeat('a', 121)])
            ->assertUnprocessable()->assertJsonPath('errors.color.0', $colourError);
        $this->postJson('/custom-orders', ['customer_name' => 'Ali', 'phone' => '901234567', 'type' => 'consultation'])
            ->assertCreated()->assertJsonPath('message', $customMessage);
        $this->postJson('/feedback', ['customer_name' => 'Ali', 'content' => 'A lovely embroidered bag.', 'rating' => 5])
            ->assertCreated()->assertJsonPath('message', $feedbackMessage);
    }

    public static function localeMessages(): array
    {
        return [
            'Uzbek' => [
                'uz',
                'Telefon raqamini +998 90 123 45 67 ko‘rinishida kiriting.',
                'Rang 120 ta belgidan oshmasligi kerak.',
                'So‘rovingiz saqlandi. Kashta tafsilotlari, narx va muddat kelishilgach buyurtma tasdiqlanadi.',
                'Fikringiz saqlandi. Tekshiruvdan so‘ng saytda ko‘rsatiladi.',
            ],
            'Russian' => [
                'ru',
                'Введите номер телефона в формате +998 90 123 45 67.',
                'Поле «Цвет» должно содержать не более 120 символов.',
                'Запрос сохранён. Заказ будет подтверждён после согласования вышивки, цены и сроков.',
                'Отзыв сохранён. Он появится на сайте после проверки.',
            ],
            'English' => [
                'en',
                'Enter a phone number in the format +998 90 123 45 67.',
                'Colour must not exceed 120 characters.',
                'Your inquiry has been saved. The order will be confirmed after the embroidery details, price and timing are agreed.',
                'Your review has been saved. It will appear on the site after moderation.',
            ],
        ];
    }
}
