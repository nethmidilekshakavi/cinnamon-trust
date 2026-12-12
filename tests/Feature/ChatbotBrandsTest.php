<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotBrandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_chat_assistant_only_gets_public_details_of_approved_brands(): void
    {
        $owner = User::factory()->create(['role' => 'buyer', 'email' => 'secret-owner@example.com']);
        $approved = Brand::create(['user_id' => $owner->id, 'name' => 'Open Spice', 'district' => 'Galle', 'contact_phone' => '0771112233']);

        $other = User::factory()->create(['role' => 'buyer']);
        $pending = Brand::create(['user_id' => $other->id, 'name' => 'Hidden Spice', 'district' => 'Matara']);
        $pending->forceFill(['status' => 'pending'])->save();

        $response = $this->getJson(route('chatbot.brands'))->assertOk();

        $response->assertJsonCount(1)->assertJsonPath('0.name', 'Open Spice')->assertJsonPath('0.district', 'Galle');

        $body = $response->getContent();
        $this->assertStringNotContainsString('secret-owner@example.com', $body);
        $this->assertStringNotContainsString('0771112233', $body);
        $this->assertStringNotContainsString('Hidden Spice', $body);
    }
}