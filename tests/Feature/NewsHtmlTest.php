

    public function test_image_upload_endpoint_needs_login_and_rejects_non_images(): void
    {
        $this->post(route('admin.news.upload-image'))->assertRedirect();

        $editor = User::factory()->role(Role::Editor)->create();
        $this->actingAs($editor)->postJson(route('admin.news.upload-image'), [
            'files' => [\Illuminate\Http\UploadedFile::fake()->create('notes.txt', 1, 'text/plain')],
        ])->assertStatus(422)->assertJsonPath('success', false);
    }
}
