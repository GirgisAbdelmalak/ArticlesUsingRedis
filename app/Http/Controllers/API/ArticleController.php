<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Article;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\ArticleResource;
use Illuminate\Support\Facades\Gate;

class ArticleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $articles = Article::all();
        if($articles->isEmpty()){
            return response()->json([
                'message'=>'No articles Found',
                'data'=>[]
            ]);
        }
        else{
            return response()->json([
                'message'=>'Articles fetched successfully',
                'data'=>$articles
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'required|image|max:2048',
        ]);

        $user = auth()->user(); // same as $request->user();

        $article = $user->articles()->create([
            'title'=>$request->title,
            'description'=>$request->description,
            'views'=>0,
            'image'=>null,
        ]);
        if($request->file('image')){
            $image = $request->file('image');
            $filename = time() . '_' . Str::random(8) . '.' .$image->getClientOriginalExtension();
            $folder = "articles/user_{$user->id}/article_{$article->id}";
            $path = $image->storeAs($folder, $filename, 'public');

            $article->update(['image' => $path]);
        }
        
        return response()->json([
            'message'=>'Article Created successfully',
            'data'=>new ArticleResource($article->load('user'))
        ]);

        
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        $article = Article::where('id', $id)->first();
        if($article){
            $article->increment('views');
            return response()->json([
                'message'=>'Article fetched successfully',
                'data'=>new ArticleResource($article->load('user'))
            ]);
        }
        else{
            return response()->json([
                'message'=>'No article found with this id',
                'data'=>[]
            ],404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
        $article = Article::findOrFail($id);
        $user = auth()->user();
        Gate::Authorize('manipulate-article', $article);

        $request->validate([
            'title'=>'sometimes|string|max:255',
            'description'=>'sometimes|string',
            'image'=>'sometimes|image'
        ]);

        $article->update([
            'title'=>$request->title,
            'description'=>$request->description
        ]);

        if($request->hasFile('image')){
            if($article->image && Storage::disk('public')->exists($article->image)){
                Storage::disk('public')->delete($article->image);
            }
            $image = $request->file('image');
            $filename = time() . "_" . Str::random(8) . "." . $image->getClientOriginalExtension();
            $folder = "articles/user_{$article->user_id}/article_{$article->id}";
            $path = $image->storeAs($folder, $filename, 'public');

            $article->update(['image'=>$path]);
        }

        return response()->json([
            'message'=>'Article updated successfully',
            'data'=>new ArticleResource($article->load('user'))
        ]);


        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $article = Article::findorfail($id);
        Gate::Authorize('manipulate-article', $article);
        if ($article->image && Storage::disk('public')->exists($article->image)){
            $directory = dirname($article->image);
            Storage::disk('public')->delete($article->image);
            if (empty(Storage::disk('public')->files($directory))) {
                Storage::disk('public')->deleteDirectory($directory);
            }
        }
        $article->delete();

        return response()->json([
            'message'=>'Article succussfully deleted'
        ]);
    }

}
