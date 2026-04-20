<?php

function _image_path($type = null, $path = null, $img = null)
    {
        $defaultImage = asset("/uploads/{$type}/default.jpg");
        if (empty($img)) {
            return $defaultImage;
        }
        $image = asset("/uploads/{$type}/{$path}/{$img}");
        return $image;
    }

    function _profile_path($type = null,$table = null, $path = null, $img = null)
    {   

       $defaultImage = asset("/uploads/default-{$type}-profile.jpg");
        if (empty($img) || $img == 'profile.jpg' || $img == 'cover.jpg' ) {
           
            return $defaultImage;
            
        }
        
        $image = asset("/uploads/{$table}/{$path}/{$img}");
       

        return $image;
    }    
    function _cover_path($type = null,$table = null, $path = null, $img = null)
    {   

       $defaultImage = asset("/uploads/default-{$type}-cover.jpg");
        if (empty($img) || $img == 'profile.jpg' || $img == 'cover.jpg' ) {
           
            return $defaultImage;
            
        }
        
        $image = asset("/uploads/{$table}/{$path}/{$img}");
       

        return $image;
    }

    function _upload_image($folder = null ,$photoType = null,$path = null,$file = null)
    {

       
        $path = $path != null ? $path : date('Y/md');
        
        $photoTypes = ['profile', 'cover'];
        if (!in_array($photoType, $photoTypes)) {
            return response()->json('This photo type not allowed', 400);
        }
        
        // Define the destination path for storing the uploaded images
        $destinationPath = "uploads/{$folder}/{$path}";
        if (!is_dir($destinationPath)) {
            File::makeDirectory($destinationPath, 0775, true);
        }
         // Generate a unique filename for the uploaded image
        $fileName = $photoType.'_' . \Str::random(8) . '.webp';
        $extension = $file->getClientOriginalExtension();
        
        // Convert and save the image as WebP format
        if ($extension === 'webp') {
            $file->move($destinationPath, $fileName);
        } else {
            $webp = Webp::make($file);
            $webp->save("{$destinationPath}/{$fileName}");
        }
        if (isset($fileName)) {
            return $fileName;
            // return response()->json([
            //     'file' => $fileName,
            //     'path' => $path,
            //     'type' => $folder,
            //     'fullPath' => _image_path($folder,$path,$fileName),
            // ], 200);
        } else {
            // return response()->json('There is an error', 400);
        }
    }


    function _icon($icon,$x = null){
        $x2 = $x != null ? $x : '';
        switch ($icon) {
            case 'room':
                echo '<i class="fa-solid fa-door-open '.$x2.'"></i>';
                break;
            
            default:
                echo '<i class="fa-solid fa-'.$icon.' '.$x2.'"></i>';
                break;
        }
    }
    function _iconServices($icon,$x = null){
        $x2 = $x != null ? $x : '';
        switch ($icon) {
            case 'room':
                return '<i class="fa-solid fa-door-open '.$x2.'"></i>';
                break;
            
            default:
            return '<i class="fa-solid fa-'.$icon.' '.$x2.'"></i>';
                break;
        }
    }