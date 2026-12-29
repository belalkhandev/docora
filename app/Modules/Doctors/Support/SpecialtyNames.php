<?php

namespace App\Modules\Doctors\Support;

final class SpecialtyNames
{
    private const array SAME_AS = [
        'cardiology' => ['cardiologist', 'cardiac', 'heart', 'heart specialist', 'heart disease', 'interventional cardiology', 'clinical cardiology'],
        'dermatology' => ['dermatologist', 'skin', 'skin specialist', 'skin & vd', 'skin and vd', 'skin & venereal diseases', 'dermatology & venereology'],
        'pediatrics' => ['pediatrician', 'paediatrics', 'paediatrician', 'child', 'child specialist', 'neonatology', 'newborn & child'],
        'orthopedics' => ['orthopedic', 'orthopaedic', 'orthopaedics', 'orthopedic surgery', 'orthopaedic surgery', 'orthopedic surgeon', 'trauma surgery', 'bone specialist'],
        'neurology' => ['neurologist', 'neuromedicine', 'neuro medicine', 'brain & nerve'],
        'gynecology' => ['gynecologist', 'gynaecology', 'gynaecologist', 'gynae', 'gynae & obs', 'gynecology & obstetrics', 'gynaecology & obstetrics', 'obstetrics & gynaecology', 'obstetrics & gynecology', 'obstetrics'],
        'medicine' => ['internal medicine', 'general medicine', 'medicine specialist', 'general physician', 'family medicine'],
        'ent' => ['otolaryngology', 'ear, nose & throat', 'ear nose throat', 'ent specialist', 'ent surgeon', 'ent & head neck surgery'],
        'endocrinology' => ['endocrinologist', 'diabetes', 'diabetology', 'hormone', 'diabetes & hormone', 'diabetes specialist', 'endocrinology & metabolism'],
        'gastroenterology' => ['gastroenterologist', 'hepatology', 'hepatologist', 'liver', 'liver specialist', 'gastroliver', 'gastro liver'],
        'ophthalmology' => ['ophthalmologist', 'eye', 'eye specialist', 'eye surgeon'],
        'psychiatry' => ['psychiatrist', 'mental health'],
        'urology' => ['urologist', 'urology surgery'],
        'surgery' => ['general surgery', 'general surgeon', 'surgeon', 'laparoscopic surgery', 'general & laparoscopic surgery', 'colorectal surgery'],
        'pulmonology' => ['pulmonologist', 'chest', 'chest specialist', 'chest medicine', 'chest diseases', 'respiratory medicine', 'asthma'],
        'nephrology' => ['nephrologist', 'kidney', 'kidney specialist', 'kidney medicine'],
        'oncology' => ['oncologist', 'cancer', 'cancer specialist', 'radiotherapy', 'radiation oncology'],
        'dentistry' => ['dentist', 'dental', 'dental surgery', 'dental surgeon', 'oral & dental surgery'],
        'physiotherapy' => ['physiotherapist'],
        'hematology' => ['hematologist', 'haematology', 'haematologist', 'blood specialist'],
        'rheumatology' => ['rheumatologist', 'arthritis', 'rheumatic diseases'],
    ];

    /** The slug of the catalog, or null for a name that nobody mapped yet. It never guesses. */
    public static function slug(string $name): ?string
    {
        $name = trim((string) preg_replace('/\s+/', ' ', mb_strtolower($name)));

        foreach (self::SAME_AS as $slug => $names) {
            if ($name === $slug || in_array($name, $names, true)) {
                return $slug;
            }
        }

        return null;
    }
}
