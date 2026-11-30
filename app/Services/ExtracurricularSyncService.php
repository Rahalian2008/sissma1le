<?php

namespace App\Services;

use App\Models\Extracurricular;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExtracurricularSyncService
{
    /**
     * Data Lengkap 11 Ekstrakurikuler dan Pesertanya
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getDataset(): array
    {
        return [
            'Pramuka' => [
                'code' => 'EKS-PRM',
                'category' => 'Kepanduan & Bela Negara',
                'pembinas' => ['Melisa Irvianti, S.Pd.', 'Sujandi, S.Sos.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'Akhdan Rafa Wijaya', 'role' => 'Penegak Bantara'],
                    ['name' => 'Akmal maulana jusuf', 'role' => 'Penegak Bantara'],
                    ['name' => 'Alfachrie reyfan iskandar', 'role' => 'Penegak Bantara'],
                    ['name' => 'alvino deannova', 'role' => 'Penegak Bantara'],
                    ['name' => 'Ariska', 'role' => 'Penegak'],
                    ['name' => 'Desti rahmawati', 'role' => 'Penegak Bantara'],
                    ['name' => 'Dimas saputra', 'role' => 'Penegak Bantara'],
                    ['name' => 'Dira Ayuniar', 'role' => 'Penegak Bantara'],
                    ['name' => 'Elross dwiyan', 'role' => 'Penegak Bantara'],
                    ['name' => 'Erlika mutiara anggio', 'role' => 'Penegak'],
                    ['name' => 'Galang', 'role' => 'Penegak Bantara'],
                    ['name' => 'Gerrard Iden Iskandar', 'role' => 'Penegak Bantara'],
                    ['name' => 'Gita keysa anggraeni', 'role' => 'Penegak Bantara'],
                    ['name' => 'Helga Arvida Hanjani', 'role' => 'Penegak Bantara'],
                    ['name' => 'Irham maulana', 'role' => 'Penegak Bantara'],
                    ['name' => 'Kalila Febrianti', 'role' => 'Penegak Bantara'],
                    ['name' => 'Kesa Aulia', 'role' => 'Penegak'],
                    ['name' => 'Keyla oktavian rahayu', 'role' => 'Penegak Bantara'],
                    ['name' => 'M. ikbal', 'role' => 'Penegak Bantara'],
                    ['name' => 'M. Pajar Maulana', 'role' => 'Penegak Bantara'],
                    ['name' => 'M.Rafli aldiansyah', 'role' => 'Penegak Bantara'],
                    ['name' => 'Marisa', 'role' => 'Penegak Bantara'],
                    ['name' => 'Marlia', 'role' => 'Penegak'],
                    ['name' => 'Mia Amelia Lestari', 'role' => 'Penegak'],
                    ['name' => 'Moch Aditia', 'role' => 'Penegak'],
                    ['name' => 'Muhamad Fahri', 'role' => 'Penegak'],
                    ['name' => 'Mutia indah dzarkira', 'role' => 'Penegak'],
                    ['name' => 'Nazwa oktaviona', 'role' => 'Penegak'],
                    ['name' => 'Niken Gamaranti', 'role' => 'Penegak'],
                    ['name' => 'Ramdan', 'role' => 'Penegak'],
                    ['name' => 'Rava Andika', 'role' => 'Penegak'],
                    ['name' => 'Ravi Andiki', 'role' => 'Penegak'],
                    ['name' => 'Rezel amalpi ahmad', 'role' => 'Penegak'],
                    ['name' => 'Ririn Eriani', 'role' => 'Penegak'],
                    ['name' => 'Rizki aditia setiawan', 'role' => 'Penegak'],
                    ['name' => 'Saktiawan', 'role' => 'Penegak'],
                    ['name' => 'Serli fatmawati', 'role' => 'Penegak'],
                    ['name' => 'Sesvika Laura', 'role' => 'Penegak'],
                    ['name' => "Shafa'atussafa'ah'Agustin", 'role' => 'Penegak'],
                    ['name' => 'Silva Nabila', 'role' => 'Penegak'],
                    ['name' => 'siti naya naurin', 'role' => 'Penegak'],
                    ['name' => 'Siti rawuddah aulia', 'role' => 'Penegak'],
                    ['name' => 'Siti syaira distiani', 'role' => 'Penegak'],
                    ['name' => 'sutardi', 'role' => 'Penegak'],
                    ['name' => 'Ujang siroz', 'role' => 'Anggota Baru'],
                    ['name' => 'Vier dava kuswara', 'role' => 'Anggota Baru'],
                    ['name' => 'Vira Puspita', 'role' => 'Anggota Baru'],
                    ['name' => 'Zulfa Syeira Maulida', 'role' => 'Anggota Baru'],
                ],
            ],

            'PMR' => [
                'code' => 'EKS-PMR',
                'name_full' => 'Palang Merah Remaja (PMR)',
                'category' => 'Kepanduan & Bela Negara',
                'pembinas' => ['Neng Siti Irma Yulia, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '11:00:00',
                'end_time' => '17:30:00',
                'location' => 'Ruang UKS',
                'members' => [
                    ['name' => 'Ainun Najah', 'role' => 'Anggota'],
                    ['name' => 'Ardo Ardafa', 'role' => 'Anggota'],
                    ['name' => 'Citra Meisila P', 'role' => 'Anggota'],
                    ['name' => 'Dewi Sinta', 'role' => 'Anggota'],
                    ['name' => 'Ega Asmarani', 'role' => 'Anggota'],
                    ['name' => 'Eko Hardiansyah', 'role' => 'Anggota'],
                    ['name' => 'Fradya Zherantiva', 'role' => 'Anggota'],
                    ['name' => 'helina Putri', 'role' => 'Anggota'],
                    ['name' => 'Imelda Putri', 'role' => 'Anggota'],
                    ['name' => 'Irfan Febrian', 'role' => 'Anggota'],
                    ['name' => 'Irham maulana', 'role' => 'Anggota'],
                    ['name' => 'Kesa Aulia', 'role' => 'Anggota'],
                    ['name' => 'laila Zharifah S', 'role' => 'Anggota'],
                    ['name' => 'Marlia', 'role' => 'Anggota'],
                    ['name' => 'Mella Agesti', 'role' => 'Anggota'],
                    ['name' => 'Mutiara Alipia', 'role' => 'Anggota'],
                    ['name' => 'Natasya', 'role' => 'Anggota'],
                    ['name' => 'Neng Ayu Lestari', 'role' => 'Anggota'],
                    ['name' => 'Nursifa Galbi', 'role' => 'Anggota'],
                    ['name' => 'Padilah', 'role' => 'Anggota'],
                    ['name' => 'Puji Anifa R', 'role' => 'Anggota'],
                    ['name' => 'Puspita Rahayu', 'role' => 'Anggota'],
                    ['name' => 'Putri Septia Ningsih', 'role' => 'Anggota'],
                    ['name' => 'Putri Sri handayani', 'role' => 'Anggota'],
                    ['name' => 'Rehan Saputra', 'role' => 'Anggota'],
                    ['name' => 'Resna Hermalia', 'role' => 'Anggota'],
                    ['name' => 'Restu Maulida Lestari', 'role' => 'Anggota'],
                    ['name' => 'Reva Silvia', 'role' => 'Anggota'],
                    ['name' => 'Riezqy Chandra', 'role' => 'Anggota'],
                    ['name' => 'Rizki Aditia', 'role' => 'Anggota'],
                    ['name' => 'Rizki Arvi', 'role' => 'Anggota'],
                    ['name' => 'Rosa Ayundia M', 'role' => 'Anggota'],
                    ['name' => 'Saena', 'role' => 'Anggota'],
                    ['name' => 'Sandi Apriliardi', 'role' => 'Anggota'],
                    ['name' => 'Sera Nopianti', 'role' => 'Anggota'],
                    ['name' => 'Serli Fatmawati', 'role' => 'Anggota'],
                    ['name' => 'Silva nopita', 'role' => 'Anggota'],
                    ['name' => 'Silvi Nuraisyah', 'role' => 'Anggota'],
                    ['name' => 'Siti Nadira', 'role' => 'Anggota'],
                    ['name' => 'Siti Syaira Distiani', 'role' => 'Anggota'],
                    ['name' => 'Ujang Siroz', 'role' => 'Anggota'],
                    ['name' => 'Wapa Naila Aprilia', 'role' => 'Anggota'],
                    ['name' => 'Wardha Zahra', 'role' => 'Anggota'],
                    ['name' => 'Wiwit Putri', 'role' => 'Anggota'],
                    ['name' => 'Zelovy Vylova V', 'role' => 'Anggota'],
                    ['name' => 'Alda Rismayanti', 'role' => 'Anggota'],
                    ['name' => 'M FAHRI', 'role' => 'Anggota'],
                    ['name' => 'MUHAMAD RAFLY', 'role' => 'Anggota'],
                ],
            ],

            'Futsal' => [
                'code' => 'EKS-FUT',
                'category' => 'Olahraga & Bela Diri',
                'pembinas' => ['Dery Nurmansyah, S.Pd.'],
                'schedule_day' => 'Rabu, Jumat',
                'start_time' => '11:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan Futsal SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'apdal jajuli', 'role' => 'Anggota'],
                    ['name' => 'alda arianti', 'role' => 'Anggota'],
                    ['name' => 'alfan', 'role' => 'Anggota'],
                    ['name' => 'alvino deannova', 'role' => 'Anggota'],
                    ['name' => 'arya', 'role' => 'Anggota'],
                    ['name' => 'Bangkit abadi', 'role' => 'Anggota'],
                    ['name' => 'Basit', 'role' => 'Anggota'],
                    ['name' => 'budi rahman', 'role' => 'Anggota'],
                    ['name' => 'chandra maulana yusuf', 'role' => 'Anggota'],
                    ['name' => 'dihan dwi septian', 'role' => 'Anggota'],
                    ['name' => 'elros', 'role' => 'Anggota'],
                    ['name' => 'elvan fairus', 'role' => 'Anggota'],
                    ['name' => 'gilang okta', 'role' => 'Anggota'],
                    ['name' => 'hasbulloh', 'role' => 'Anggota'],
                    ['name' => 'ibnu alwan', 'role' => 'Anggota'],
                    ['name' => 'kifli', 'role' => 'Anggota'],
                    ['name' => 'linggar dwi aditia', 'role' => 'Anggota'],
                    ['name' => 'm. ghiyas ramdhani', 'role' => 'Anggota'],
                    ['name' => 'm. iqbal', 'role' => 'Anggota'],
                    ['name' => 'm. rafka aliansyah', 'role' => 'Anggota'],
                    ['name' => 'm. saepul munajat', 'role' => 'Anggota'],
                    ['name' => 'm. taupik kurohman', 'role' => 'Anggota'],
                    ['name' => 'm.rafli aldiansyah', 'role' => 'Anggota'],
                    ['name' => 'm.septian ramadan', 'role' => 'Anggota'],
                    ['name' => 'm.zahran fairuz aldzuhriansyah', 'role' => 'Anggota'],
                    ['name' => 'maulana', 'role' => 'Anggota'],
                    ['name' => 'miftah fariz', 'role' => 'Anggota'],
                    ['name' => 'moch. nauval ibnu aqil', 'role' => 'Anggota'],
                    ['name' => 'Muhammad Fauzan', 'role' => 'Anggota'],
                    ['name' => 'muhammad rakha nur adabi', 'role' => 'Anggota'],
                    ['name' => 'muhammad restu firmansyah', 'role' => 'Anggota'],
                    ['name' => 'nanda nopitasari', 'role' => 'Anggota'],
                    ['name' => 'nirmansah', 'role' => 'Anggota'],
                    ['name' => 'nopitasari', 'role' => 'Anggota'],
                    ['name' => 'pahri agustian', 'role' => 'Anggota'],
                    ['name' => 'parhan kurniawan', 'role' => 'Anggota'],
                    ['name' => 'pian saputra', 'role' => 'Anggota'],
                    ['name' => 'raffa syaukani al-ghifary', 'role' => 'Anggota'],
                    ['name' => 'rafip lutvianto', 'role' => 'Anggota'],
                    ['name' => 'raka cahya putra', 'role' => 'Anggota'],
                    ['name' => 'ramdan', 'role' => 'Anggota'],
                    ['name' => 'rayza nugraha ramdan', 'role' => 'Anggota'],
                    ['name' => 'rizki aditia setiawan', 'role' => 'Anggota'],
                    ['name' => 'rizqi', 'role' => 'Anggota'],
                    ['name' => 'sakila', 'role' => 'Anggota'],
                    ['name' => 'sera nopianti', 'role' => 'Anggota'],
                    ['name' => 'syafira nazwa hoirunnisa', 'role' => 'Anggota'],
                    ['name' => 'u.hikal', 'role' => 'Anggota'],
                    ['name' => 'watam haryadi', 'role' => 'Anggota'],
                    ['name' => 'winda rahmawati', 'role' => 'Anggota'],
                    ['name' => 'rafka nuriansyah', 'role' => 'Anggota'],
                    ['name' => 'dimas saputra', 'role' => 'Anggota'],
                ],
            ],

            'Volley Ball' => [
                'code' => 'EKS-VL',
                'name_full' => 'Volley Ball',
                'category' => 'Olahraga & Bela Diri',
                'pembinas' => ['Muhyidin Abdurrasyid, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan Voli SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'AFDAL FAUJAN HILMANSYAH', 'role' => 'Anggota'],
                    ['name' => 'AGHNIA FATIHA', 'role' => 'Anggota'],
                    ['name' => 'AGUNG PANJI NUGROHO', 'role' => 'Anggota'],
                    ['name' => 'AHMAD MAULANA', 'role' => 'Anggota'],
                    ['name' => 'AHMAD ZAKKI', 'role' => 'Anggota'],
                    ['name' => 'ALESIA MAHARANI', 'role' => 'Anggota'],
                    ['name' => 'ALFAN', 'role' => 'Anggota'],
                    ['name' => 'ANINDITA SHERRA ASSYIFANIA', 'role' => 'Anggota'],
                    ['name' => 'ARTI DESRIANA', 'role' => 'Anggota'],
                    ['name' => 'ASEP ANJAR', 'role' => 'Anggota'],
                    ['name' => 'DENA', 'role' => 'Anggota'],
                    ['name' => 'DESTI', 'role' => 'Anggota'],
                    ['name' => 'DIMAS ANGGARA', 'role' => 'Anggota'],
                    ['name' => 'ESA NURFADILAH', 'role' => 'Anggota'],
                    ['name' => 'FAREL RAMA SEPTIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'FERI FADLI', 'role' => 'Anggota'],
                    ['name' => 'GILANG ANUGRAH', 'role' => 'Anggota'],
                    ['name' => 'HENDRIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'ILHAM ABDUSSALAM', 'role' => 'Anggota'],
                    ['name' => 'KEYLA OKTAVIANI RAHAYU', 'role' => 'Anggota'],
                    ['name' => 'KIRANA ZAHRASITA KUSNOMO', 'role' => 'Anggota'],
                    ['name' => 'M. AFDAL FAUJI', 'role' => 'Anggota'],
                    ['name' => 'M. IQBAL', 'role' => 'Anggota'],
                    ['name' => 'M. KELPIN', 'role' => 'Anggota'],
                    ['name' => 'M. RAFKA ALIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'M.FEBRIAN', 'role' => 'Anggota'],
                    ['name' => 'MOCH. PADLI', 'role' => 'Anggota'],
                    ['name' => 'NABILA ROHMATUNNISA', 'role' => 'Anggota'],
                    ['name' => 'NADIA DWI CAHYA', 'role' => 'Anggota'],
                    ['name' => 'NADLIF', 'role' => 'Anggota'],
                    ['name' => 'NAYLA AGUSTIN', 'role' => 'Anggota'],
                    ['name' => 'NURSYILA', 'role' => 'Anggota'],
                    ['name' => 'NURWALIAH HANIFAH', 'role' => 'Anggota'],
                    ['name' => 'PENTI', 'role' => 'Anggota'],
                    ['name' => 'PRADITA SAEPUL ROHMAN', 'role' => 'Anggota'],
                    ['name' => 'PUJI ANIFA RAHMAWATI', 'role' => 'Anggota'],
                    ['name' => 'RAFFA SYAUKANI AL-GHIFARY', 'role' => 'Anggota'],
                    ['name' => 'RAFLI ARDIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'RAI RAMA GUMELAR SANJAYA', 'role' => 'Anggota'],
                    ['name' => 'RAISA ANDINI AZAHRA', 'role' => 'Anggota'],
                    ['name' => 'RANI', 'role' => 'Anggota'],
                    ['name' => 'RAPLI PAISAL', 'role' => 'Anggota'],
                    ['name' => 'REZEL AMALPI AHMAD', 'role' => 'Anggota'],
                    ['name' => 'ROBBY', 'role' => 'Anggota'],
                    ['name' => 'ROSA AYUNDIA MARETTA', 'role' => 'Anggota'],
                    ['name' => 'SAFFINA DWI DAMAYANTI', 'role' => 'Anggota'],
                    ['name' => 'SALSA MULYA AYU', 'role' => 'Anggota'],
                    ['name' => 'SAQILLA SHAFWA APRILIA', 'role' => 'Anggota'],
                    ['name' => 'SATRIA AQIL ARIEF', 'role' => 'Anggota'],
                    ['name' => 'SEPTIAN', 'role' => 'Anggota'],
                    ['name' => 'SESVIKA LAURA', 'role' => 'Anggota'],
                    ['name' => 'SHAFA', 'role' => 'Anggota'],
                    ['name' => 'SITI SYAIRA DISTIANI', 'role' => 'Anggota'],
                    ['name' => 'SYAF ALZABAR', 'role' => 'Anggota'],
                    ['name' => 'TRYGONA AIIRDIIVENUS PAMUNGKAS', 'role' => 'Anggota'],
                    ['name' => 'UJANG NIFTAH', 'role' => 'Anggota'],
                    ['name' => 'YULIA PIGGIO SUKO', 'role' => 'Anggota'],
                    ['name' => 'ZELOVY VYLOVA VANEZH', 'role' => 'Anggota'],
                ],
            ],

            'Papkhas' => [
                'code' => 'EKS-PK',
                'name_full' => 'Papkhas',
                'category' => 'Kepanduan & Bela Negara',
                'pembinas' => ['Eni Rahayu, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Area Kampus SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'Akhdan Rafa Wijaya', 'role' => 'Anggota'],
                    ['name' => 'alfachrie reyfan iskandar', 'role' => 'Anggota'],
                    ['name' => 'alvira nurliani', 'role' => 'Anggota'],
                    ['name' => 'Anindya Huwaidah Apsari', 'role' => 'Anggota'],
                    ['name' => 'Bilqis Nurhilaliyah', 'role' => 'Anggota'],
                    ['name' => 'Delen nur patma Yana', 'role' => 'Anggota'],
                    ['name' => 'Fradya zherantiva', 'role' => 'Anggota'],
                    ['name' => 'Harfi Maula Firizki', 'role' => 'Anggota'],
                    ['name' => 'Hasna oktavia', 'role' => 'Anggota'],
                    ['name' => 'Intan Alifia Nuraini', 'role' => 'Anggota'],
                    ['name' => 'Intan Nureni', 'role' => 'Anggota'],
                    ['name' => 'Irfan Febrian Ibrarim', 'role' => 'Anggota'],
                    ['name' => 'isyaura raffina hanung suryadi', 'role' => 'Anggota'],
                    ['name' => 'Kesa Aulia', 'role' => 'Anggota'],
                    ['name' => 'Kirana Zahrasita Kusnomo', 'role' => 'Anggota'],
                    ['name' => 'Liani adinia putri', 'role' => 'Anggota'],
                    ['name' => 'M Iqbal', 'role' => 'Anggota'],
                    ['name' => 'M. Rezky Rama Prada', 'role' => 'Anggota'],
                    ['name' => 'M.Rafka Aliansyah', 'role' => 'Anggota'],
                    ['name' => 'Marlia', 'role' => 'Anggota'],
                    ['name' => 'Meri Sabna', 'role' => 'Anggota'],
                    ['name' => 'moh aditia', 'role' => 'Anggota'],
                    ['name' => 'Muhamad fahri', 'role' => 'Anggota'],
                    ['name' => 'Muhamad iqbal permana', 'role' => 'Anggota'],
                    ['name' => 'Muhamad Rama Akbar', 'role' => 'Anggota'],
                    ['name' => 'Neng Zulfatul Hidayah', 'role' => 'Anggota'],
                    ['name' => 'Niken Gamaranti', 'role' => 'Anggota'],
                    ['name' => 'Nopitasari', 'role' => 'Anggota'],
                    ['name' => 'Noval Alfanuri', 'role' => 'Anggota'],
                    ['name' => 'Nurul Hotimah', 'role' => 'Anggota'],
                    ['name' => 'putri agustian susanti', 'role' => 'Anggota'],
                    ['name' => 'Rahmawati Ningrum', 'role' => 'Anggota'],
                    ['name' => 'Rehan Saputra', 'role' => 'Anggota'],
                    ['name' => 'Restu maulida lestari', 'role' => 'Anggota'],
                    ['name' => 'Rezel amalpi Ahmad', 'role' => 'Anggota'],
                    ['name' => 'Riezqy chandra adhie lakhsmana', 'role' => 'Anggota'],
                    ['name' => 'Robbi Cahyadi', 'role' => 'Anggota'],
                    ['name' => 'Sadira adinda diana', 'role' => 'Anggota'],
                    ['name' => 'Sesvika Laura', 'role' => 'Anggota'],
                    ['name' => 'sima zahira', 'role' => 'Anggota'],
                    ['name' => 'siti shopa awaliah', 'role' => 'Anggota'],
                    ['name' => 'Sola putri taulani', 'role' => 'Anggota'],
                    ['name' => 'Sutardi', 'role' => 'Anggota'],
                    ['name' => 'syeina sri ayu wulandari', 'role' => 'Anggota'],
                    ['name' => 'Tiyan listiani', 'role' => 'Anggota'],
                    ['name' => 'Tri Aprilia Lestari', 'role' => 'Anggota'],
                ],
            ],

            'Marching Band' => [
                'code' => 'EKS-MARC',
                'name_full' => 'Marching Band',
                'category' => 'Seni, Musik & Budaya',
                'pembinas' => ['Restu, S.Pd.'],
                'schedule_day' => 'Selasa, Kamis',
                'start_time' => '11:00:00',
                'end_time' => '17:30:00',
                'location' => 'Lapangan Utama SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'Ai Safitri', 'role' => 'Anggota'],
                    ['name' => 'Aisyah', 'role' => 'Anggota'],
                    ['name' => 'Alda Arianti', 'role' => 'Anggota'],
                    ['name' => 'Alvira nurliani', 'role' => 'Anggota'],
                    ['name' => 'Amanda Natasya', 'role' => 'Anggota'],
                    ['name' => 'Amirah nur alilah', 'role' => 'Anggota'],
                    ['name' => 'Anisa altafiani', 'role' => 'Anggota'],
                    ['name' => 'Aria musthofa', 'role' => 'Anggota'],
                    ['name' => 'Azka Syifa Aulia', 'role' => 'Anggota'],
                    ['name' => 'Belqezthie Ramadhannia Amara', 'role' => 'Anggota'],
                    ['name' => 'Belva Alfathir Rabbani', 'role' => 'Anggota'],
                    ['name' => 'Bilqis Nurhilaliyah', 'role' => 'Anggota'],
                    ['name' => 'Cahaya Nabila', 'role' => 'Anggota'],
                    ['name' => 'riezqy chandra adhie laksmana', 'role' => 'Anggota'],
                    ['name' => 'Chyntiya Apriliani Pratiwi', 'role' => 'Anggota'],
                    ['name' => 'Dera nurhasanah', 'role' => 'Anggota'],
                    ['name' => 'Dewi sinta', 'role' => 'Anggota'],
                    ['name' => 'Dewi syifha', 'role' => 'Anggota'],
                    ['name' => 'Dzaki maulana al majid', 'role' => 'Anggota'],
                    ['name' => 'Ega Asmarani', 'role' => 'Anggota'],
                    ['name' => 'Fajar Ardiansyah', 'role' => 'Anggota'],
                    ['name' => 'Febrian Akbar', 'role' => 'Anggota'],
                    ['name' => 'Ferdiansyah putra', 'role' => 'Anggota'],
                    ['name' => 'FITRI', 'role' => 'Anggota'],
                    ['name' => 'Imelda putri', 'role' => 'Anggota'],
                    ['name' => 'Intan Nureni', 'role' => 'Anggota'],
                    ['name' => 'Irfan Febrian Ibrahim', 'role' => 'Anggota'],
                    ['name' => 'Isyaura raffina hanung suryadi', 'role' => 'Anggota'],
                    ['name' => 'kailla insani Istiqomah', 'role' => 'Anggota'],
                    ['name' => 'Kaji yusuf', 'role' => 'Anggota'],
                    ['name' => 'Kania Silvia Apriliani', 'role' => 'Anggota'],
                    ['name' => 'Kansa', 'role' => 'Anggota'],
                    ['name' => 'kayla rusdiana', 'role' => 'Anggota'],
                    ['name' => 'Kesya aura jahra', 'role' => 'Anggota'],
                    ['name' => 'Keyla Oktaviani Rahayu', 'role' => 'Anggota'],
                    ['name' => 'Khumaira yasmin', 'role' => 'Anggota'],
                    ['name' => 'M. Faturahman alfiandesa', 'role' => 'Anggota'],
                    ['name' => 'M.LUTPI KAMAL', 'role' => 'Anggota'],
                    ['name' => 'Meiti Rianti', 'role' => 'Anggota'],
                    ['name' => 'Mita Riana', 'role' => 'Anggota'],
                    ['name' => 'Moch faresya endramu\'min', 'role' => 'Anggota'],
                    ['name' => 'MOCH MANARUL HIDAYAT', 'role' => 'Anggota'],
                    ['name' => 'Mohammad Nurfaizi Romadhon', 'role' => 'Anggota'],
                    ['name' => 'Muhamad Ruslan Mulyadi', 'role' => 'Anggota'],
                    ['name' => 'Muhammad Fauzan adima', 'role' => 'Anggota'],
                    ['name' => 'Naila Heryanti', 'role' => 'Anggota'],
                    ['name' => 'Nanda novitasari', 'role' => 'Anggota'],
                    ['name' => 'Nasya adila kirana', 'role' => 'Anggota'],
                    ['name' => 'Natasya Tantia Islami', 'role' => 'Anggota'],
                    ['name' => 'Nawaf Fadilatul nur ikhsan', 'role' => 'Anggota'],
                    ['name' => 'Neng anne aprilia', 'role' => 'Anggota'],
                    ['name' => 'Nova', 'role' => 'Anggota'],
                    ['name' => 'NURMALA', 'role' => 'Anggota'],
                    ['name' => 'Nurul Marleni', 'role' => 'Anggota'],
                    ['name' => 'Pajar Nuriswan', 'role' => 'Anggota'],
                    ['name' => 'putri sri Handayani', 'role' => 'Anggota'],
                    ['name' => 'Radit anugrah Aprilian pratama', 'role' => 'Anggota'],
                    ['name' => 'Ramdan', 'role' => 'Anggota'],
                    ['name' => 'Rani', 'role' => 'Anggota'],
                    ['name' => 'Regita Audina Putri', 'role' => 'Anggota'],
                    ['name' => 'Rehan saputra', 'role' => 'Anggota'],
                    ['name' => 'Repi Dwi Oktaviani', 'role' => 'Anggota'],
                    ['name' => 'Resna hermalia', 'role' => 'Anggota'],
                    ['name' => 'Rijki setiawan', 'role' => 'Anggota'],
                    ['name' => 'Rina', 'role' => 'Anggota'],
                    ['name' => 'Rinda ariana', 'role' => 'Anggota'],
                    ['name' => 'Risma', 'role' => 'Anggota'],
                    ['name' => 'Robi cahyadi', 'role' => 'Anggota'],
                    ['name' => 'Salsabila Ramadhani', 'role' => 'Anggota'],
                    ['name' => 'Sandi apriliardi', 'role' => 'Anggota'],
                    ['name' => 'sandi muhamad akbar', 'role' => 'Anggota'],
                    ['name' => 'Sarah maulidiawati', 'role' => 'Anggota'],
                    ['name' => 'Selvi', 'role' => 'Anggota'],
                    ['name' => 'Sera nopianti', 'role' => 'Anggota'],
                    ['name' => 'Serli fatmawati', 'role' => 'Anggota'],
                    ['name' => 'Serlia sari', 'role' => 'Anggota'],
                    ['name' => 'Shafa\'atussafa\'ah\'agustin', 'role' => 'Anggota'],
                    ['name' => 'Silva Nabila', 'role' => 'Anggota'],
                    ['name' => 'Silvi putri hendryana', 'role' => 'Anggota'],
                    ['name' => 'Sintia Wati', 'role' => 'Anggota'],
                    ['name' => 'Siti Mariah', 'role' => 'Anggota'],
                    ['name' => 'Siti rahmah', 'role' => 'Anggota'],
                    ['name' => 'Siti shopa awaliah', 'role' => 'Anggota'],
                    ['name' => 'Sulastri', 'role' => 'Anggota'],
                    ['name' => 'Syeina sri ayu wulandari', 'role' => 'Anggota'],
                    ['name' => 'Talita', 'role' => 'Anggota'],
                    ['name' => 'Topan Abiasa Pasmala', 'role' => 'Anggota'],
                    ['name' => 'Ujang Siroz', 'role' => 'Anggota'],
                    ['name' => 'Wapa nayla', 'role' => 'Anggota'],
                    ['name' => 'Wilda Dewiyanti', 'role' => 'Anggota'],
                    ['name' => 'Wina handayani', 'role' => 'Anggota'],
                    ['name' => 'Winda rahmawati', 'role' => 'Anggota'],
                    ['name' => 'Yumi yanti', 'role' => 'Anggota'],
                    ['name' => 'Neng Zulfatul hidayah', 'role' => 'Anggota'],
                ],
            ],

            'DKs-Art' => [
                'code' => 'EKS-DKS',
                'name_full' => 'DKs-Art (Dekorasi & Seni)',
                'category' => 'Akademik & Sains',
                'pembinas' => ['Ata Sri Mulyanti, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Sanggar Seni SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'Andini Aprilia', 'role' => 'Anggota'],
                    ['name' => 'Arin Albian', 'role' => 'Anggota'],
                    ['name' => 'Ariyanti', 'role' => 'Anggota'],
                    ['name' => 'Hasna Oktavia', 'role' => 'Anggota'],
                    ['name' => 'Imelda Putri', 'role' => 'Anggota'],
                    ['name' => 'Intan Nuraeni', 'role' => 'Anggota'],
                    ['name' => 'Isma', 'role' => 'Anggota'],
                    ['name' => 'Kalila Febriyanti', 'role' => 'Anggota'],
                    ['name' => 'Karunia', 'role' => 'Anggota'],
                    ['name' => 'Kesya Aura Jahra', 'role' => 'Anggota'],
                    ['name' => 'Liani Adinia Putri', 'role' => 'Anggota'],
                    ['name' => 'Marwah', 'role' => 'Anggota'],
                    ['name' => 'Mida Sari', 'role' => 'Anggota'],
                    ['name' => 'Mutiara', 'role' => 'Anggota'],
                    ['name' => 'Nadia Putri Anggraeni', 'role' => 'Anggota'],
                    ['name' => 'Nanda Novitasari', 'role' => 'Anggota'],
                    ['name' => 'Natasya', 'role' => 'Anggota'],
                    ['name' => 'Nova', 'role' => 'Anggota'],
                    ['name' => 'Nurkhalifah', 'role' => 'Anggota'],
                    ['name' => 'Nurul Marleni', 'role' => 'Anggota'],
                    ['name' => 'Nurwaliah Hanipah', 'role' => 'Anggota'],
                    ['name' => 'Reyine Meyza Putri Kuswara', 'role' => 'Anggota'],
                    ['name' => 'Rika Tiara', 'role' => 'Anggota'],
                    ['name' => 'Saskia Queenita', 'role' => 'Anggota'],
                    ['name' => 'Selvi', 'role' => 'Anggota'],
                    ['name' => 'Sera Novianti', 'role' => 'Anggota'],
                    ['name' => 'Sheila Sintia Sindiana', 'role' => 'Anggota'],
                    ['name' => 'Silvi Putri Hendriyana', 'role' => 'Anggota'],
                    ['name' => 'Siti Nuryani', 'role' => 'Anggota'],
                    ['name' => 'Siti Wilda Widianti', 'role' => 'Anggota'],
                    ['name' => 'Suci Wulandari', 'role' => 'Anggota'],
                    ['name' => 'Wardah Zahra Nurasyifa', 'role' => 'Anggota'],
                    ['name' => 'Yulia Pigio Suko', 'role' => 'Anggota'],
                ],
            ],

            'Doremi Band & Karawitan' => [
                'code' => 'EKS-BAND',
                'name_full' => 'Doremi Band & Karawitan',
                'category' => 'Seni, Musik & Budaya',
                'pembinas' => ['Ilham Maulana, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Studio Musik SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'Afriliani', 'role' => 'Anggota'],
                    ['name' => 'ainun najah', 'role' => 'Anggota'],
                    ['name' => 'ajeng azizatul zahra', 'role' => 'Anggota'],
                    ['name' => 'alesia maharani agustin', 'role' => 'Anggota'],
                    ['name' => 'Alvino Deannova', 'role' => 'Anggota'],
                    ['name' => 'Amanda Natasya', 'role' => 'Anggota'],
                    ['name' => 'Angga', 'role' => 'Anggota'],
                    ['name' => 'Aulia wiliyanti', 'role' => 'Anggota'],
                    ['name' => 'Belqezthie R.A', 'role' => 'Anggota'],
                    ['name' => 'Bintang panca septian', 'role' => 'Anggota'],
                    ['name' => 'Carissa saqueena', 'role' => 'Anggota'],
                    ['name' => 'Citra Kirana', 'role' => 'Anggota'],
                    ['name' => 'Citra Meisila Putri', 'role' => 'Anggota'],
                    ['name' => 'dara anggun p', 'role' => 'Anggota'],
                    ['name' => 'Devin Nurpalah', 'role' => 'Anggota'],
                    ['name' => 'dewi syifha', 'role' => 'Anggota'],
                    ['name' => 'Dhimas', 'role' => 'Anggota'],
                    ['name' => 'Dimas Anggara', 'role' => 'Anggota'],
                    ['name' => 'dina rochmatunnisa az-zahra', 'role' => 'Anggota'],
                    ['name' => 'Dinar', 'role' => 'Anggota'],
                    ['name' => 'Eko Hardiasnyah', 'role' => 'Anggota'],
                    ['name' => 'febrian akbar', 'role' => 'Anggota'],
                    ['name' => 'Gita', 'role' => 'Anggota'],
                    ['name' => 'Ikbal Maulana', 'role' => 'Anggota'],
                    ['name' => 'Kailla Insani Istiqomah', 'role' => 'Anggota'],
                    ['name' => 'kinanti agistiani', 'role' => 'Anggota'],
                    ['name' => 'Kirana', 'role' => 'Anggota'],
                    ['name' => 'M Riko As Sidiq', 'role' => 'Anggota'],
                    ['name' => 'MUHAMAD SYAMSUDDIN GIYANTORO', 'role' => 'Anggota'],
                    ['name' => 'M. Dzildjian', 'role' => 'Anggota'],
                    ['name' => 'M.adli zakaria', 'role' => 'Anggota'],
                    ['name' => 'Midasari', 'role' => 'Anggota'],
                    ['name' => 'Muhamad fauzi', 'role' => 'Anggota'],
                    ['name' => 'mutia sri rahayu', 'role' => 'Anggota'],
                    ['name' => 'Naila Heryanti', 'role' => 'Anggota'],
                    ['name' => 'Nasyahra aisyah latifha', 'role' => 'Anggota'],
                    ['name' => 'Natasya tantia', 'role' => 'Anggota'],
                    ['name' => 'Nayla A', 'role' => 'Anggota'],
                    ['name' => 'Neng Ayu Lestari', 'role' => 'Anggota'],
                    ['name' => 'Nopa', 'role' => 'Anggota'],
                    ['name' => 'nursyila andara', 'role' => 'Anggota'],
                    ['name' => 'puji anifa rahmawati', 'role' => 'Anggota'],
                    ['name' => 'putri agustian susanti', 'role' => 'Anggota'],
                    ['name' => 'Raffa Syaukani Al-Ghifary', 'role' => 'Anggota'],
                    ['name' => 'Rafka Nuriansya', 'role' => 'Anggota'],
                    ['name' => 'Rafli', 'role' => 'Anggota'],
                    ['name' => 'Ramdan', 'role' => 'Anggota'],
                    ['name' => 'Riezqy Chandra Adhie Lakhsmana', 'role' => 'Anggota'],
                    ['name' => 'Rizqi', 'role' => 'Anggota'],
                    ['name' => 'Robi cahyadi', 'role' => 'Anggota'],
                    ['name' => 'Sabila khumaira', 'role' => 'Anggota'],
                    ['name' => 'Sabrina', 'role' => 'Anggota'],
                    ['name' => 'Sakila', 'role' => 'Anggota'],
                    ['name' => 'salsa mulya ayu', 'role' => 'Anggota'],
                    ['name' => 'Satria Aqil Arief', 'role' => 'Anggota'],
                    ['name' => 'Serlia Sari', 'role' => 'Anggota'],
                    ['name' => 'Sesvika Laura', 'role' => 'Anggota'],
                    ['name' => 'Shafaatussafa\'ah Agustin', 'role' => 'Anggota'],
                    ['name' => 'Shalma A', 'role' => 'Anggota'],
                    ['name' => 'Silva Nopita Ayu', 'role' => 'Anggota'],
                    ['name' => 'sipa Aulia', 'role' => 'Anggota'],
                    ['name' => 'Syafira Nazwa Hoirunnisa', 'role' => 'Anggota'],
                    ['name' => 'syla apriliana', 'role' => 'Anggota'],
                    ['name' => 'vira arzelita', 'role' => 'Anggota'],
                    ['name' => 'Yosa Yolianda Saputra', 'role' => 'Anggota'],
                    ['name' => 'Zihanastiani M', 'role' => 'Anggota'],
                ],
            ],

            'IRMA' => [
                'code' => 'EKS-IRMA',
                'name_full' => 'Ikatan Remaja Masjid (IRMA)',
                'category' => 'Keagamaan & Rohani',
                'pembinas' => ['Bahrul Ulum, S.S.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Masjid SMAN 1 Lengkong',
                'members' => [
                    ['name' => 'Agan', 'role' => 'Anggota'],
                    ['name' => 'Akmal', 'role' => 'Anggota'],
                    ['name' => 'Alda rismayanti', 'role' => 'Anggota'],
                    ['name' => 'Alya wulandari', 'role' => 'Anggota'],
                    ['name' => 'Amimah', 'role' => 'Anggota'],
                    ['name' => 'Citra', 'role' => 'Anggota'],
                    ['name' => 'Dinah Nuraina', 'role' => 'Anggota'],
                    ['name' => 'Echa', 'role' => 'Anggota'],
                    ['name' => 'Erlika', 'role' => 'Anggota'],
                    ['name' => 'Fitri', 'role' => 'Anggota'],
                    ['name' => 'Fradya Zherantiva', 'role' => 'Anggota'],
                    ['name' => 'Icha', 'role' => 'Anggota'],
                    ['name' => 'Indriyani', 'role' => 'Anggota'],
                    ['name' => 'Kesa Aulia', 'role' => 'Anggota'],
                    ['name' => 'Kesya', 'role' => 'Anggota'],
                    ['name' => 'Laila', 'role' => 'Anggota'],
                    ['name' => 'M. Yusuf bahtiar', 'role' => 'Anggota'],
                    ['name' => 'M.Rezky', 'role' => 'Anggota'],
                    ['name' => 'Meri Sabna', 'role' => 'Anggota'],
                    ['name' => 'Moch.Gamawan', 'role' => 'Anggota'],
                    ['name' => 'Moh.Septa', 'role' => 'Anggota'],
                    ['name' => 'Nadipa', 'role' => 'Anggota'],
                    ['name' => 'Ridwan', 'role' => 'Anggota'],
                    ['name' => 'Rosa Ayundia Maretta', 'role' => 'Anggota'],
                    ['name' => 'Shalma', 'role' => 'Anggota'],
                    ['name' => 'Sigit', 'role' => 'Anggota'],
                    ['name' => 'Syalfa', 'role' => 'Anggota'],
                    ['name' => 'Ugun', 'role' => 'Anggota'],
                    ['name' => 'Winda', 'role' => 'Anggota'],
                    ['name' => 'Windy', 'role' => 'Anggota'],
                    ['name' => 'Yumi', 'role' => 'Anggota'],
                    ['name' => 'Zahra', 'role' => 'Anggota'],
                ],
            ],

            'KIR' => [
                'code' => 'EKS-KIR',
                'name_full' => 'Karya Ilmiah Remaja (KIR)',
                'category' => 'Akademik & Sains',
                'pembinas' => ['Ai Kartini, S.Pd.'],
                'schedule_day' => 'Jumat',
                'start_time' => '14:00:00',
                'end_time' => '17:30:00',
                'location' => 'Laboratorium IPA',
                'members' => [
                    ['name' => 'Aisyah', 'role' => 'Anggota'],
                    ['name' => 'Ananda nur wahid Saputra', 'role' => 'Anggota'],
                    ['name' => 'Arin apriani', 'role' => 'Anggota'],
                    ['name' => 'Bilqis Nurhilaliyah', 'role' => 'Anggota'],
                    ['name' => 'Dahliya Srirahayu', 'role' => 'Anggota'],
                    ['name' => 'Dira ayuniar', 'role' => 'Anggota'],
                    ['name' => 'Isyaura Raffina H.s', 'role' => 'Anggota'],
                    ['name' => 'Laila Zharifah Syahnania', 'role' => 'Anggota'],
                    ['name' => 'Marwa muslimah', 'role' => 'Anggota'],
                    ['name' => 'muhamad restu Firmansyah', 'role' => 'Anggota'],
                    ['name' => 'Nadia Agustina', 'role' => 'Anggota'],
                    ['name' => 'Nursifa galbi aeni', 'role' => 'Anggota'],
                    ['name' => 'Ramdan', 'role' => 'Anggota'],
                    ['name' => 'Reva Aulia', 'role' => 'Anggota'],
                    ['name' => 'Ririn eriyani', 'role' => 'Anggota'],
                    ['name' => 'Ryva syariefatuz Zahra', 'role' => 'Anggota'],
                    ['name' => 'sandi', 'role' => 'Anggota'],
                    ['name' => 'Siska putri puspita', 'role' => 'Anggota'],
                    ['name' => 'Siti Firda', 'role' => 'Anggota'],
                    ['name' => 'siti Irma Rahma Wati', 'role' => 'Anggota'],
                    ['name' => 'syalfa salsabila rudiana', 'role' => 'Anggota'],
                    ['name' => 'Wapa naila aprilia', 'role' => 'Anggota'],
                    ['name' => 'Yessi Pridia Rosa', 'role' => 'Anggota'],
                ],
            ],

            'Computer Club' => [
                'code' => 'EKS-CC',
                'name_full' => 'Computer Club',
                'category' => 'Teknologi & Multimedia',
                'pembinas' => ['Rahmat Hidayat, S.Kom.'],
                'schedule_day' => 'Kamis, Jumat',
                'start_time' => '11:00:00',
                'end_time' => '17:30:00',
                'location' => 'Laboratorium Komputer',
                'members' => [
                    ['name' => 'EVEN SEPTIADA RAMADANI', 'role' => 'Anggota'],
                    ['name' => 'SITI PIRDA MAULANI', 'role' => 'Anggota'],
                    ['name' => 'ICHA AZAHRA', 'role' => 'Anggota'],
                    ['name' => 'NADIPA EKA SAPITRI', 'role' => 'Anggota'],
                    ['name' => 'IRWAN', 'role' => 'Anggota'],
                    ['name' => 'MUHAMMAD FAISSAL AGUSTA', 'role' => 'Anggota'],
                    ['name' => 'GALIH MUHAMAD FAJAR', 'role' => 'Anggota'],
                    ['name' => 'KARUNIA', 'role' => 'Anggota'],
                    ['name' => 'RISTI NUR ANJANI', 'role' => 'Anggota'],
                    ['name' => 'LUCKY SUTIAWAN', 'role' => 'Anggota'],
                    ['name' => 'M.ADLI ZAKARIA', 'role' => 'Anggota'],
                    ['name' => 'TIA SANTIKA', 'role' => 'Anggota'],
                    ['name' => 'SITI NAZWA MUNAWAROH', 'role' => 'Anggota'],
                    ['name' => 'PUTRI SEPTIA NINGSIH', 'role' => 'Anggota'],
                    ['name' => 'YESSI PRIDIA ROSA', 'role' => 'Anggota'],
                    ['name' => 'WINDI PEBRIANTI', 'role' => 'Anggota'],
                    ['name' => 'SHALMA ANZZANI MUTAQIN', 'role' => 'Anggota'],
                    ['name' => 'EKO HARDIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'ARIN APRIANI', 'role' => 'Anggota'],
                    ['name' => 'SITI DALPA SANIA', 'role' => 'Anggota'],
                    ['name' => 'YUNITA OKTAVIANI', 'role' => 'Anggota'],
                    ['name' => 'FITRI', 'role' => 'Anggota'],
                    ['name' => 'ELMIRA SALSABILA', 'role' => 'Anggota'],
                    ['name' => 'SABRINA ANAYA ALKHANSA', 'role' => 'Anggota'],
                    ['name' => 'MUHAMAD RAMA AKBAR', 'role' => 'Anggota'],
                    ['name' => 'RATIH', 'role' => 'Anggota'],
                    ['name' => 'INTAN', 'role' => 'Anggota'],
                    ['name' => 'REFI ANGGARA PUTRA', 'role' => 'Anggota'],
                    ['name' => 'LINDA', 'role' => 'Anggota'],
                    ['name' => 'KANSA REGINA PUTRI', 'role' => 'Anggota'],
                    ['name' => 'DELEN NUR PATMA YANA', 'role' => 'Anggota'],
                    ['name' => 'IBNU ALWAN', 'role' => 'Anggota'],
                    ['name' => 'VIKRY RAMDHANI', 'role' => 'Anggota'],
                    ['name' => 'MISBAH', 'role' => 'Anggota'],
                    ['name' => 'SAQILLA SHAFWA APRILIA', 'role' => 'Anggota'],
                    ['name' => 'RAIHAN ADISKA', 'role' => 'Anggota'],
                    ['name' => 'AURA KAROMAH', 'role' => 'Anggota'],
                    ['name' => 'WILDAN RADITIA', 'role' => 'Anggota'],
                    ['name' => 'DAHLIYA SRIRAHAYU', 'role' => 'Anggota'],
                    ['name' => 'UJANG SIROZ', 'role' => 'Anggota'],
                    ['name' => 'ASRI', 'role' => 'Anggota'],
                    ['name' => 'MUHAMAD REPAN', 'role' => 'Anggota'],
                    ['name' => 'ARIEN ALBIAN', 'role' => 'Anggota'],
                    ['name' => 'SAFFINA DWI DAMAYANTI', 'role' => 'Anggota'],
                    ['name' => 'SITI IRMA RAHMAWATI', 'role' => 'Anggota'],
                    ['name' => 'MOCH. GAMAWAN ARDHI MULYANA', 'role' => 'Anggota'],
                    ['name' => 'RYVA SYARIEFATUZ ZAHRA', 'role' => 'Anggota'],
                    ['name' => 'SITI MAEMANAH', 'role' => 'Anggota'],
                    ['name' => 'IRVAN HERMANSAH', 'role' => 'Anggota'],
                    ['name' => 'NADIA AGUSTINA', 'role' => 'Anggota'],
                    ['name' => 'SISKA PUTRI PUSPITA', 'role' => 'Anggota'],
                    ['name' => 'RIFAL NURHAKIM', 'role' => 'Anggota'],
                    ['name' => 'MUHAMAD RESTU FIRMANSYAH', 'role' => 'Anggota'],
                    ['name' => 'SITI RAHMAWATI', 'role' => 'Anggota'],
                    ['name' => 'FAZAR ARKA SAPUTRA', 'role' => 'Anggota'],
                    ['name' => 'ANANDA NUR WAHID SAPUTRA', 'role' => 'Anggota'],
                    ['name' => 'RAKA CAHYA PUTRA', 'role' => 'Anggota'],
                    ['name' => 'MUHAMAD FAUZI', 'role' => 'Anggota'],
                    ['name' => 'MARWA MUSLIMAH', 'role' => 'Anggota'],
                    ['name' => 'REVA AULIA', 'role' => 'Anggota'],
                    ['name' => 'SILFI SABILA', 'role' => 'Anggota'],
                    ['name' => 'RIEZQI CHANDRA ADHI LAKHSMANA', 'role' => 'Anggota'],
                    ['name' => 'RIRIN ERIYANI', 'role' => 'Anggota'],
                    ['name' => 'PUTRI NURHADIS HABIBILAH', 'role' => 'Anggota'],
                    ['name' => 'ALISSA R SHOFANA', 'role' => 'Anggota'],
                    ['name' => 'SRI MULYASARI', 'role' => 'Anggota'],
                    ['name' => 'AJI SUTIANSAH', 'role' => 'Anggota'],
                    ['name' => 'IRHAM MAULANA', 'role' => 'Anggota'],
                    ['name' => 'DIRA AYUNIAR', 'role' => 'Anggota'],
                    ['name' => 'MUTIARA ALIPIA', 'role' => 'Anggota'],
                    ['name' => 'SITI NURAZIZAH', 'role' => 'Anggota'],
                    ['name' => 'SIGIT RAMDANI', 'role' => 'Anggota'],
                    ['name' => 'SAENA', 'role' => 'Anggota'],
                    ['name' => 'NURSIFA GALBI AENI', 'role' => 'Anggota'],
                    ['name' => 'ARYA MUSTHOFA', 'role' => 'Anggota'],
                    ['name' => 'HELINA', 'role' => 'Anggota'],
                    ['name' => 'SILVIA', 'role' => 'Anggota'],
                    ['name' => 'NENG SRI ADELIA YUSUF', 'role' => 'Anggota'],
                    ['name' => 'EKA PUTRI PRATIWI', 'role' => 'Anggota'],
                    ['name' => 'WARDAHTUL ASROR', 'role' => 'Anggota'],
                    ['name' => 'DANIA SUCI JULIANTI', 'role' => 'Anggota'],
                    ['name' => 'PRIATNA ALVIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'AULIA AZ\'ZAHRA', 'role' => 'Anggota'],
                    ['name' => 'SITI ANNISA NURAINI', 'role' => 'Anggota'],
                    ['name' => 'REZA PIRMANSYAH', 'role' => 'Anggota'],
                    ['name' => 'DIKY ARDIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'NURUL HOTIMAH', 'role' => 'Anggota'],
                    ['name' => 'NOPA JULIANTI', 'role' => 'Anggota'],
                    ['name' => 'ASTI ANANTA', 'role' => 'Anggota'],
                    ['name' => 'RENA', 'role' => 'Anggota'],
                    ['name' => 'BAIS ABDILAH', 'role' => 'Anggota'],
                    ['name' => 'AMA MATARROBI', 'role' => 'Anggota'],
                    ['name' => 'REHAN SAPUTRA', 'role' => 'Anggota'],
                    ['name' => 'RAZKA MUZAKI', 'role' => 'Anggota'],
                    ['name' => 'EGA ASMARANI', 'role' => 'Anggota'],
                    ['name' => 'SERLI FATMAWATI', 'role' => 'Anggota'],
                    ['name' => 'MOCH HARIRI', 'role' => 'Anggota'],
                    ['name' => 'SITI NADIRA AMIN', 'role' => 'Anggota'],
                    ['name' => 'DILLA PUSPITA', 'role' => 'Anggota'],
                    ['name' => 'MAESAROH', 'role' => 'Anggota'],
                    ['name' => 'DIHAN DIDO', 'role' => 'Anggota'],
                    ['name' => 'RIZKI ADIT SETIAWAN', 'role' => 'Anggota'],
                    ['name' => 'HASAN HARIRI', 'role' => 'Anggota'],
                    ['name' => 'CHIKA ANAYA RUSDIANA', 'role' => 'Anggota'],
                    ['name' => 'AZMI PRAJA MUSTIKA', 'role' => 'Anggota'],
                    ['name' => 'M.USNI', 'role' => 'Anggota'],
                    ['name' => 'M. ANDHIKA. PRATAMA', 'role' => 'Anggota'],
                    ['name' => 'RIMA ELPARIYANI', 'role' => 'Anggota'],
                    ['name' => 'WIWIT PUTRI NURAZIZAH', 'role' => 'Anggota'],
                    ['name' => 'DAPA', 'role' => 'Anggota'],
                    ['name' => 'DESRIYANTI', 'role' => 'Anggota'],
                    ['name' => 'HELGA ARVIDA HANJANI', 'role' => 'Anggota'],
                    ['name' => 'TIARA LAURA AMELIA', 'role' => 'Anggota'],
                    ['name' => 'ASYILA FADILAH IRAWAN', 'role' => 'Anggota'],
                    ['name' => 'BUNGA FAIRI NURYL S', 'role' => 'Anggota'],
                    ['name' => 'DINI SEPTIA RAMADHAN', 'role' => 'Anggota'],
                    ['name' => 'DZAKI MAULANA AL MAJID', 'role' => 'Anggota'],
                    ['name' => 'ECHA', 'role' => 'Anggota'],
                    ['name' => 'FAUJI HIKMATULAH', 'role' => 'Anggota'],
                    ['name' => 'KESA AULIA', 'role' => 'Anggota'],
                    ['name' => 'MUHAMMAD AZRIL APRIANA', 'role' => 'Anggota'],
                    ['name' => 'SARHAN SIDIK', 'role' => 'Anggota'],
                    ['name' => 'SITI KHOVIFAH INDAH PARAWANSYA', 'role' => 'Anggota'],
                    ['name' => 'ZIHANNASTIANI MELDI', 'role' => 'Anggota'],
                    ['name' => 'MIDA SARI', 'role' => 'Anggota'],
                    ['name' => 'RESA', 'role' => 'Anggota'],
                    ['name' => 'AIBTIHAR SAEPUL SHAAR', 'role' => 'Anggota'],
                    ['name' => 'BUNGA NURMALA SARI', 'role' => 'Anggota'],
                    ['name' => 'DWI REZA TASLIMA', 'role' => 'Anggota'],
                    ['name' => 'HAIKAL', 'role' => 'Anggota'],
                    ['name' => 'M.YUSUP HTIAR', 'role' => 'Anggota'],
                    ['name' => 'MOCH MANARUL HIDAYAT', 'role' => 'Anggota'],
                    ['name' => 'NATASYA', 'role' => 'Anggota'],
                    ['name' => 'PUSPITA', 'role' => 'Anggota'],
                    ['name' => 'NENENG ISMAYAWATI', 'role' => 'Anggota'],
                    ['name' => 'SASKIA SAPUTRI', 'role' => 'Anggota'],
                    ['name' => 'YULIA PINGGIO SUKO', 'role' => 'Anggota'],
                    ['name' => 'AMELIA', 'role' => 'Anggota'],
                    ['name' => 'FAUZAN NURDIANSYAH', 'role' => 'Anggota'],
                    ['name' => 'GILAR RAMADHAN', 'role' => 'Anggota'],
                    ['name' => 'HARFI MAULANA FIRIZKI', 'role' => 'Anggota'],
                    ['name' => 'INTAN PERMATASARI', 'role' => 'Anggota'],
                    ['name' => 'M.FADILLAH', 'role' => 'Anggota'],
                    ['name' => 'MOH.SEPTA', 'role' => 'Anggota'],
                    ['name' => 'MUHAMMAD FIKRI PERMANA', 'role' => 'Anggota'],
                    ['name' => 'CANTIKA KURNIAWAN RAMADANI', 'role' => 'Anggota'],
                    ['name' => 'CLARA OCTASYA NAZAHWA', 'role' => 'Anggota'],
                    ['name' => 'JEMMY AWALIA', 'role' => 'Anggota'],
                    ['name' => 'SILVA NOPITA AYU', 'role' => 'Anggota'],
                    ['name' => 'YUNINDA ANDRANI', 'role' => 'Anggota'],
                    ['name' => 'ZAHRA NISA', 'role' => 'Anggota'],
                    ['name' => 'CARISSA AQUEENA AL-GUMAISHA FIRMANSYAH', 'role' => 'Anggota'],
                    ['name' => 'M. FIRLI FAUZAN', 'role' => 'Anggota'],
                    ['name' => 'MAWAR', 'role' => 'Anggota'],
                    ['name' => 'NURSYILA ANDARA', 'role' => 'Anggota'],
                    ['name' => 'SILSI AMELIA KARTINI', 'role' => 'Anggota'],
                    ['name' => 'SITI SEKAR AYU', 'role' => 'Anggota'],
                    ['name' => 'SUMITRA', 'role' => 'Anggota'],
                    ['name' => 'UGUN', 'role' => 'Anggota'],
                    ['name' => 'AULIA WILIYANTI', 'role' => 'Anggota'],
                    ['name' => 'CINDY NOVIANI', 'role' => 'Anggota'],
                    ['name' => 'DIMAS SETIAWAN', 'role' => 'Anggota'],
                    ['name' => 'M. FATURAHMAN ALFIANDESA', 'role' => 'Anggota'],
                    ['name' => 'NITA PURBASARI', 'role' => 'Anggota'],
                    ['name' => 'NUR VIA ZULIANTI', 'role' => 'Anggota'],
                    ['name' => 'RIKA TIARA', 'role' => 'Anggota'],
                    ['name' => 'SITI NURYANI', 'role' => 'Anggota'],
                    ['name' => 'SITI RAWUDDAH AULIA', 'role' => 'Anggota'],
                ],
            ],
        ];
    }

    /**
     * Normalisasi nama untuk pencocokan yang fleksibel
     */
    public static function cleanName(string $name): string
    {
        // Hilangkan titik di tengah kata seperti MUHAMMAD.FAISSAL.AGUSTA -> MUHAMMAD FAISSAL AGUSTA
        $clean = str_replace('.', ' ', $name);
        // Hilangkan karakter non-alfanumerik kecuali spasi
        $clean = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $clean);
        // Hilangkan spasi ganda
        $clean = preg_replace('/\s+/', ' ', $clean);

        return trim(strtoupper($clean));
    }

    /**
     * Cari ID Siswa berdasarkan Nama secara cerdas (Fuzzy + Inisial)
     *
     * @param  Collection<int, Student>  $allStudents
     */
    public static function findStudentId(string $inputName, $allStudents): ?int
    {
        $cleanedInput = self::cleanName($inputName);
        if (empty($cleanedInput)) {
            return null;
        }

        // Custom alias dictionary untuk singkatan / ejaan khusus dokumen 2025
        $aliases = [
            'U HIKAL' => 'UJANG HIKAL',
            'ISYAURA RAFFINA H S' => 'ISYAURA RAFFINA HANUNG SURYADI',
            'ELVAN FAIRUS' => 'ELVAN FAIRUZ ALBINA',
            'WAPA NAYLA' => 'WAPA NAILA APRILIA',
            'CARISSA SAQUEENA' => 'CARISSA AQUEENA AL GUMAISHA FIRMANSYAH',
            'MUHAMMAD FAUZAN ADIMA' => 'MUHAMAD FAUZAN',
            'ERLIKA MUTIARA ANGGIO' => 'ERLIKA MUTIARA ANGGIONO',
            'M REZKY' => 'M REZKY RAMA PRADA',
            'ROSA AYUNDIA M' => 'ROSA AYUNDIA MARETTA',
            'PUJI ANIFA R' => 'PUJI ANIFA RAHMAWATI',
            'CITRA MEISILA P' => 'CITRA MEISILA PUTRI',
            'M FAHRI' => 'MUHAMAD FAHRI',
            'MUHAMAD RAFLY' => 'MUHAMAD RAFLI ALDIANSYAH',
            'M RAFLI ALDIANSYAH' => 'MUHAMAD RAFLI ALDIANSYAH',
            'ALDA RISMAYANTI' => 'ALDA RISMAYANTI',
            'SHAFA ATUSSAFA AH AGUSTIN' => 'SHAFA ATUSSAFA AH AGUSTIN',
            'RIEZQY CHANDRA ADHIE LAKHSMANA' => 'RIEZQI CHANDRA ADHI LAKHSMANA',
            'RIEZQY CHANDRA ADHIE LAKSMANA' => 'RIEZQI CHANDRA ADHI LAKHSMANA',
            'RIEZQY CHANDRA' => 'RIEZQI CHANDRA ADHI LAKHSMANA',
            'SITI FIRDA' => 'SITI PIRDA MAULANI',
            'WINDY' => 'WINDI PEBRIANTI',
            'WINDA' => 'WINDA RAHMAWATI',
        ];

        if (isset($aliases[$cleanedInput])) {
            $cleanedInput = $aliases[$cleanedInput];
        }

        // 1. Exact match pada nama bersih
        foreach ($allStudents as $student) {
            $studentClean = self::cleanName($student->name);
            if ($studentClean === $cleanedInput) {
                return $student->id;
            }
        }

        // 2. Contains match (input terkandung dalam nama siswa atau nama siswa terkandung dalam input)
        // Hanya jika panjang kata cukup signifikan (minimal 2 kata atau 6 karakter)
        if (strlen($cleanedInput) >= 6) {
            foreach ($allStudents as $student) {
                $studentClean = self::cleanName($student->name);
                if (str_contains($studentClean, $cleanedInput) || str_contains($cleanedInput, $studentClean)) {
                    return $student->id;
                }
            }
        }

        // 3. Normalisasi inisial umum: M -> MUHAMAD/MUHAMMAD, MOCH -> MOCHAMAD, FAHRI -> FAHRI, dll
        $expandedInput = preg_replace('/\bM\b/', 'MUHAMAD', $cleanedInput);
        $expandedInput = preg_replace('/\bMOCH\b/', 'MOCHAMAD', $expandedInput);
        $expandedInput = preg_replace('/\s+/', ' ', $expandedInput);

        foreach ($allStudents as $student) {
            $studentClean = self::cleanName($student->name);
            $studentCleanExpanded = preg_replace('/\bM\b/', 'MUHAMAD', $studentClean);
            $studentCleanExpanded = preg_replace('/\bMOCH\b/', 'MOCHAMAD', $studentCleanExpanded);
            $studentCleanExpanded = preg_replace('/\s+/', ' ', $studentCleanExpanded);

            if ($studentCleanExpanded === $expandedInput || str_contains($studentCleanExpanded, $expandedInput) || str_contains($expandedInput, $studentCleanExpanded)) {
                return $student->id;
            }
        }

        // 4. Fuzzy Levenshtein / similar_text match
        $bestMatchId = null;
        $highestSimilarity = 0;

        foreach ($allStudents as $student) {
            $studentClean = self::cleanName($student->name);
            similar_text($cleanedInput, $studentClean, $percent);
            if ($percent > $highestSimilarity) {
                $highestSimilarity = $percent;
                $bestMatchId = $student->id;
            }
        }

        if ($highestSimilarity >= 82) {
            return $bestMatchId;
        }

        return null;
    }

    /**
     * Jalankan Sinkronisasi Ekstrakurikuler dan Pesertanya
     *
     * @return array<string, mixed>
     */
    public static function syncAll(): array
    {
        $dataset = self::getDataset();
        $allStudents = Student::all(['id', 'name', 'nisn', 'class_id']);
        $allTeachers = Teacher::all(['id', 'name', 'nip']);

        $summary = [];
        $totalMatchedMembers = 0;
        $totalInputMembers = 0;

        foreach ($dataset as $ekskulName => $info) {
            // 1. Temukan / Buat Ekstrakurikuler
            $code = $info['code'];
            $category = $info['category'];
            $nameFull = $info['name_full'] ?? $ekskulName;

            // Cari pembina utama
            $pembinaNameFirst = $info['pembinas'][0] ?? null;
            $mainTeacher = null;
            if ($pembinaNameFirst) {
                $cleanPembina = preg_replace('/,.*$/', '', $pembinaNameFirst);
                $mainTeacher = $allTeachers->first(fn ($t) => str_contains($t->name, $cleanPembina));
            }

            $ekskul = Extracurricular::where('code', $code)
                ->orWhere('name', $ekskulName)
                ->orWhere('name', $nameFull)
                ->first();

            $ekskulData = [
                'code' => $code,
                'name' => $nameFull,
                'category' => $category,
                'teacher_id' => $mainTeacher?->id,
                'schedule_day' => $info['schedule_day'] ?? 'Jumat',
                'start_time' => $info['start_time'] ?? '14:00:00',
                'end_time' => $info['end_time'] ?? '17:30:00',
                'location' => $info['location'] ?? 'Area SMAN 1 Lengkong',
                'is_active' => true,
            ];

            if ($ekskul) {
                $ekskul->update($ekskulData);
            } else {
                $ekskul = Extracurricular::create($ekskulData);
            }

            // Sync Pembina ke extracurricular_teacher
            foreach ($info['pembinas'] as $idx => $pName) {
                $cleanP = preg_replace('/,.*$/', '', $pName);
                $t = $allTeachers->first(fn ($teach) => str_contains($teach->name, $cleanP));
                if ($t) {
                    DB::table('extracurricular_teacher')->updateOrInsert(
                        [
                            'extracurricular_id' => $ekskul->id,
                            'teacher_id' => $t->id,
                        ],
                        [
                            'role' => ($idx === 0) ? 'Pembina Utama' : 'Pembina Pendamping',
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }

            // 2. Hubungkan Siswa Peserta
            $matchedCount = 0;
            $unmatchedNames = [];

            foreach ($info['members'] as $m) {
                $totalInputMembers++;
                $rawName = trim($m['name']);
                $role = $m['role'] ?? 'Anggota';

                $studentId = self::findStudentId($rawName, $allStudents);

                if ($studentId) {
                    $matchedCount++;
                    $totalMatchedMembers++;

                    DB::table('extracurricular_student')->updateOrInsert(
                        [
                            'extracurricular_id' => $ekskul->id,
                            'student_id' => $studentId,
                        ],
                        [
                            'role' => $role,
                            'joined_at' => now()->startOfYear(),
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                } else {
                    $unmatchedNames[] = $rawName;
                }
            }

            $summary[$nameFull] = [
                'total_input' => count($info['members']),
                'matched' => $matchedCount,
                'unmatched' => count($unmatchedNames),
                'unmatched_list' => $unmatchedNames,
            ];
        }

        return [
            'total_input' => $totalInputMembers,
            'total_matched' => $totalMatchedMembers,
            'summary' => $summary,
        ];
    }
}
