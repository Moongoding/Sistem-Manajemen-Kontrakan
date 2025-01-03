<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Price;


class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::all();
        // dd($rooms);
        return view('rooms.index', compact('rooms'));
    }

    public function create()
    {
        $Values = DB::select("SHOW COLUMNS FROM rooms WHERE Field = 'status'");

        // Proses hasil untuk mendapatkan daftar nilai ENUM
        $type = $Values[0]->Type;
        preg_match("/^enum\((.*)\)$/", $type, $matches);
        $status = array_map(function ($value) {
            return trim($value, "'");
        }, explode(",", $matches[1]));
        // dd($status);
        return view('rooms.create', compact('status'));
    }

    public function store(Request $request)
    {
        // dd($request);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:Kosong,Isi',
            'harga' => 'required|numeric|min:0',  // Validasi harga
            'prices' => 'required|array',
            'prices.*.payment_type' => 'required|in:dp,lunas,tahunan,bulanan,harian',
            'prices.*.amount' => 'required|numeric|min:0'
        ]);

        // Room::create([
        //     'name' => $validated['name'],
        //     'description' => $validated['description'],
        //     'status' => $validated['status'],
        //     'harga' => $validated['harga'],  // Menyimpan harga
        // ]);

        DB::transaction(function () use ($request) {
            // Simpan kamar
            $room = Room::create([
                'name' => $request->name,
                'description' => $request->description,
                'status' => $request->status,
                'harga' => $request->harga
            ]);

            foreach ($request->prices as $price) {
                Price::create([
                    'room_id' => $room->id,
                    'payment_type' => $price['payment_type'],
                    'amount' => $price['amount'],
                ]);
            }
        });


        // return redirect()->route('rooms');
        return redirect()->route('rooms')->with('success', 'Berhasil Membuat Data Kamar.');
    }


    public function edit(Room $room)
    {
        return view('rooms.edit', compact('room'));
    }

    public function update(Request $request, $id)
    {
        // dd($request);
        $room = Room::findOrFail($id);
        $harga = $request->input('harga', $room->harga);
        $room->update($request->only(['name', 'status', 'harga']));
        $request->validate([
            'name' => 'required|string|max:255',
            'status' => 'required|in:Kosong,Terisi,Perbaikan',
            'description' => 'nullable|string',
            'harga' => 'required|numeric',
        ]);

        $room = Room::findOrFail($id);
        $room->update([
            'name' => $request->name,
            'status' => $request->status,
            'description' => $request->description,
            'harga' => $harga,
        ]);
        return redirect()->route('rooms')->with('success', 'Data kamar berhasil diperbarui!');
    }


    public function destroy(Room $room)
    {
        $room->delete();
        return redirect()->route('rooms.index')->with('success', 'Room deleted successfully.');
    }
}
