<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Support\ProductOptions;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductOptionsTest extends TestCase
{
    public function test_admin_choices_are_normalized_without_changing_existing_ids(): void
    {
        $options = ProductOptions::normalize([
            'material' => [
                0 => ['id' => 'obsolete', 'label' => 'Old', '_remove' => '1'],
                2 => ['id' => '', 'label' => ' Paxta va ipak ', 'translations' => ['ru' => ' Хлопок и шёлк ', 'en' => '']],
                3 => ['id' => '', 'label' => '', 'translations' => ['ru' => '', 'en' => '']],
                5 => ['id' => 'stable-id', 'label' => 'Changed label'],
            ],
            'color' => [['id' => 'cream', 'label' => ' Krem ', 'swatch' => '#abc']],
        ]);

        $this->assertSame([0, 1], array_keys($options['material']));
        $this->assertSame('paxta-va-ipak', $options['material'][0]['id']);
        $this->assertSame('Paxta va ipak', $options['material'][0]['label']);
        $this->assertSame(['ru' => 'Хлопок и шёлк'], $options['material'][0]['translations']);
        $this->assertSame('stable-id', $options['material'][1]['id']);
        $this->assertSame('#AABBCC', $options['color'][0]['swatch']);
        $this->assertSame([], ProductOptions::normalize(null));
        $this->assertSame([], ProductOptions::normalize([]));
        $longLabel = str_repeat('a', 80);
        $this->assertSame(str_repeat('a', 64), ProductOptions::normalize(['size' => [['label' => $longLabel]]])['size'][0]['id']);
    }

    public function test_public_options_translate_labels_and_fall_back_without_exposing_translation_metadata(): void
    {
        $product = new Product(['variant_options' => ['material' => [
            ['id' => 'cotton', 'label' => 'Paxta', 'translations' => ['ru' => 'Хлопок', 'en' => 'Cotton']],
            ['id' => 'linen', 'label' => 'Zig‘ir'],
        ]]]);

        $this->assertSame(['id' => 'cotton', 'label' => 'Хлопок'], ProductOptions::groups($product, 'ru')['material'][0]);
        $this->assertSame('Cotton', ProductOptions::groups($product, 'en')['material'][0]['label']);
        $this->assertSame('Paxta', ProductOptions::groups($product, 'uz')['material'][0]['label']);
        $this->assertSame('Zig‘ir', ProductOptions::groups($product, 'en')['material'][1]['label']);
    }

    public function test_duplicate_ids_are_rejected_only_within_their_group_and_errors_preserve_input_indices(): void
    {
        $valid = ProductOptions::normalize(['material' => [['id' => 'standard', 'label' => 'Paxta']], 'size' => [['id' => 'standard', 'label' => 'M']]]);
        $this->assertCount(2, $valid);

        try {
            ProductOptions::normalize(['material' => [0 => ['_remove' => '1'], 2 => ['id' => 'cotton', 'label' => 'Paxta'], 5 => ['id' => 'cotton', 'label' => 'Takror']]]);
            $this->fail('Duplicate IDs must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('variant_options.material.5.id', $exception->errors());
        }
    }

    public function test_removed_and_blank_rows_do_not_consume_the_twenty_choice_limit(): void
    {
        $rows = array_fill(0, 20, ['_remove' => '1']);
        $rows[] = ['id' => '', 'label' => ''];
        for ($index = 0; $index < 20; $index++) {
            $rows[] = ['id' => 'choice-'.$index, 'label' => 'Option '.$index];
        }

        $this->assertCount(20, ProductOptions::normalize(['size' => $rows])['size']);
    }

    #[DataProvider('invalidConfigurations')]
    public function test_invalid_product_configuration_is_rejected(array $input): void
    {
        $this->expectException(ValidationException::class);
        ProductOptions::normalize($input);
    }

    public static function invalidConfigurations(): array
    {
        return [
            'unknown group' => [['price' => [['id' => 'cheap', 'label' => 'Free']]]],
            'not a row' => [['size' => ['invalid']]],
            'price injection' => [['size' => [['id' => 'm', 'label' => 'M', 'price' => 1]]]],
            'unsafe id' => [['size' => [['id' => '<script>', 'label' => 'M']]]],
            'missing label' => [['size' => [['id' => 'm', 'label' => '']]]],
            'label too long' => [['size' => [['id' => 'm', 'label' => str_repeat('x', 81)]]]],
            'unknown locale' => [['size' => [['id' => 'm', 'label' => 'M', 'translations' => ['xx' => 'M']]]]],
            'unsafe swatch' => [['color' => [['id' => 'red', 'label' => 'Qizil', 'swatch' => 'url(javascript:alert(1))']]]],
            'swatch on material' => [['material' => [['id' => 'cotton', 'label' => 'Paxta', 'swatch' => '#ffffff']]]],
            'too many choices' => [['size' => array_map(fn (int $index): array => ['id' => 'choice-'.$index, 'label' => 'Option '.$index], range(0, 20))]],
        ];
    }
}
