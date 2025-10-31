<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;


class Controller {

    public function create(Request $request){
        $statusExiste = $request->has('status');

        $status = $request->query('status');

        $query = User::query();

        if ($statusExiste){
            if(!empty($status)){
                $query->where('status', $status);
                $user = $query->get();
            }
        }else{
            $user = User::all();
        }
        
        return  view('ajout', compact('user'));
    }

    public function store(Request $request){
        
        $request->validate([
            'noms' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'telephone' => 'required|string|max:20',
        ], [
            'noms.required' => 'Le nom est obligatoire',
            'noms.max' => 'Le nom ne doit pas dépasser 255 caractères', 
            'email.required' => 'L\'email est obligatoire',
            'email.email' => 'L\'email doit être une adresse valide',
            'email.unique' => 'Cet email est déjà utilisé',
            'telephone.required' => 'Le téléphone est obligatoire',
            'telephone.max' => 'Le numéro de téléphone ne doit pas dépasser 20 caractères'
        ]);

        $user = new User();
        $user->noms = $request->input('noms');
        $user->email = $request->input('email');
        $user->telephone = $request->input('telephone');
        $user->status = 'non envoye';
        $user->save();

        $user = User::all();
        
        return view('ajout', compact('user'));
    }

    public function import(Request $request){
        $request->validate([
            'csvFile' => 'required|mimes:csv,txt',
        ], [
            'csvFile.required' => 'Veuillez sélectionner un fichier CSV',
            'csvFile.mimes' => 'Le fichier doit être au format CSV',
        ]);

        $path = $request->file('csvFile')->getRealPath();
        $file = fopen($path, 'r');
        fgetcsv($file); 

        while (($row = fgetcsv($file)) !== false) {
            User::create([
                'noms' => $row[0],
                'email' => $row[1],
                'telephone' => $row[2],
                'status' => 'non envoye',
            ]);
        }

        fclose($file);

        return redirect()->route('ajout.create');
    }

}
