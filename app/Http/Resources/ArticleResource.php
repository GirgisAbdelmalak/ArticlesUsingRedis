<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArticleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'views' => $this->views,
            'image' => $this->image,
            'image_url' => $this->image 
                ? asset('storage/' . $this->image) 
                : null,
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
