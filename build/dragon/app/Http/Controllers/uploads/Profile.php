<?php

namespace App\Http\Controllers\uploads;


use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File; 
use Illuminate\Support\Facades\DB; 

class Profile extends Controller
{
  

public function photo(Request $request)
{
    $id = $request->filled('id') ? $request->input('id') : null;
    $type = $request->input('type');
    $table = $request->input('table');
    $photoType = $request->input('phototype');
    $path = $request->input('path');

    $request->validate([
        'file' => 'required|image|max:10000',
    ]);

    $photoTypes = ['profile', 'cover', 'logo'];
    if (!in_array($photoType, $photoTypes)) {
        return response()->json(['message' => 'This photo type not allowed'], 400);
    }

    // مسار التخزين
    $destinationPath = "uploads/{$table}/{$path}";
    if (!is_dir($destinationPath)) {
        File::makeDirectory($destinationPath, 0775, true);
    }

    // اسم الملف مع الامتداد الحقيقي
    $extension = $request->file('file')->getClientOriginalExtension();
    $fileName = $photoType . '_' . \Str::random(8) . '.' . $extension;

    // نقل الملف كما هو بدون تحويل
    $request->file('file')->move($destinationPath, $fileName);

    // تحديث قاعدة البيانات إذا كان يوجد id
    if (!empty($id)) {
        DB::table($table)->where('id', $id)->update([$photoType => $fileName]);
    }

    return response()->json([
        'message' => 'The ' . $photoType . ' photo has been changed.',
        'file' => $fileName,
        'path' => $path,
        'table' => $table,
        'type' => $type,
        'fullPath' => _image_path($type, $path, $fileName),
    ], 200);
}


}