<?php

class Koneksi
{
    private $host = "localhost";
    private $user = "root";
    private $password = "";          // kosongkan dulu (default Laragon)
    private $database = "klinikabyadhpaket4"; // ganti sesuai nama database kamu

    private $koneksi;

    public function __construct()
    {
        $this->koneksi = mysqli_connect(
            $this->host,
            $this->user,
            $this->password,
            $this->database
        );

        $this->cekKoneksi();

        mysqli_set_charset($this->koneksi, "utf8mb4");
    }

    public function cekKoneksi()
    {
        if (!$this->koneksi) {
            die("Koneksi database gagal: " . mysqli_connect_error());
        }
    }

    public function getKoneksi()
    {
        return $this->koneksi;
    }
}

$database = new Koneksi();

return $database->getKoneksi();