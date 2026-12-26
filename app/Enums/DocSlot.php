<?php

namespace App\Enums;

enum DocSlot: string
{
    case Receipt = 'receipt';
    case FundingProof = 'funding_proof'; // SK Penerima / bukti transfer (Dana Masuk)
    case Krs = 'krs';
    case Khs = 'khs';
    case Transcript = 'transcript';
    case UktBill = 'uktbill';
    case Photo = 'photo';
    case Certificate = 'certificate';
    case ProofSubmit = 'proof_submit';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Struk', self::FundingProof => 'SK / Bukti Transfer', self::Krs => 'KRS',
            self::Khs => 'KHS', self::Transcript => 'Transkrip Nilai', self::UktBill => 'Invoice UKT',
            self::Photo => 'Foto', self::Certificate => 'Sertifikat', self::ProofSubmit => 'Bukti Submit',
        };
    }

    /** Folder virtual di Explorer Arsip. */
    public function folder(): ArchiveFolder
    {
        return match ($this) {
            self::Receipt => ArchiveFolder::Keuangan,
            self::Krs, self::Khs, self::Transcript, self::UktBill => ArchiveFolder::Akademik,
            self::Photo, self::Certificate => ArchiveFolder::Kegiatan,
            self::FundingProof, self::ProofSubmit => ArchiveFolder::Resmi,
        };
    }

    /** @return self[] */
    public static function academicSlots(): array
    {
        return [self::Krs, self::Khs, self::Transcript, self::UktBill];
    }
}
