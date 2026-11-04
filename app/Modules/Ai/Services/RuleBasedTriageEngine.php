<?php

declare(strict_types=1);

namespace App\Modules\Ai\Services;

use App\Modules\Ai\Contracts\TriageEngine;
use App\Modules\Ai\Data\TriageResult;

final class RuleBasedTriageEngine implements TriageEngine
{
    private const array RULES = [
        'Cardiology' => [['chest', 'heart', 'palpitation', 'blood pressure', 'hypertension', 'breathless'], 'Your symptoms may be related to the heart or circulation.'],
        'Dermatology' => [['skin', 'rash', 'itch', 'acne', 'pimple', 'hair fall', 'eczema', 'allergy'], 'This sounds like a skin, hair or allergy-related concern.'],
        'Pediatrics' => [['child', 'baby', 'infant', 'newborn', 'my son', 'my daughter', 'toddler', 'kids'], "For a child's health concern, a pediatrician is the right first stop."],
        'Orthopedics' => [['knee', 'joint', 'bone', 'fracture', 'back pain', 'shoulder', 'sprain', 'neck pain'], 'This appears to involve bones, joints or muscles.'],
        'Neurology' => [['headache', 'migraine', 'seizure', 'numbness', 'dizzy', 'dizziness', 'tremor', 'memory'], 'These symptoms can be linked to the nervous system.'],
        'Gynecology' => [['pregnan', 'period', 'menstrua', 'pcos', 'pelvic', 'fertility'], 'This is best assessed by a women\'s health specialist.'],
        'ENT' => [['earache', 'ear pain', 'ears', 'my ear', 'throat', 'tonsil', 'sinus', 'hearing', 'nose', 'blocked nose'], 'This looks like an ear, nose or throat problem.'],
        'Endocrinology' => [['diabet', 'sugar', 'thyroid', 'hormone', 'weight gain', 'excessive thirst'], 'Your symptoms may be hormonal or related to blood sugar.'],
        'Gastroenterology' => [['stomach', 'gastric', 'acidity', 'vomit', 'diarrhea', 'constipation', 'liver', 'abdominal'], 'This seems related to the digestive system.'],
        'Ophthalmology' => [['eye', 'vision', 'blurry', 'cataract', 'glasses'], 'This appears to be an eye or vision concern.'],
        'Psychiatry' => [['anxiety', 'anxious', 'depress', 'sleep', 'insomnia', 'panic', 'stress'], 'This may be related to mental wellbeing, which is as important as physical health.'],
    ];

    private const array EMERGENCY = ['severe chest pain', 'cannot breathe', "can't breathe", 'unconscious', 'stroke', 'heavy bleeding', 'suicid'];

    private const array SOON = ['severe', 'worse', 'high fever', 'bleeding', 'three days', 'a week', 'weeks'];

    private const array ADVICE = [
        'emergency' => ['Call 999 or go to the nearest emergency department immediately.', 'Do not wait for an online appointment.'],
        'soon' => ['Try to see a doctor within the next 24–48 hours.', 'Note when the symptoms started and anything that makes them better or worse.'],
        'routine' => ['Book a regular consultation at a time that suits you.', 'Bring any previous prescriptions and test reports to your visit.'],
    ];

    public function triage(string $symptoms, array $specialties): TriageResult
    {
        $text = mb_strtolower($symptoms);

        $scored = [];

        foreach (self::RULES as $specialty => [$keywords, $summary]) {
            $score = count(array_filter($keywords, fn (string $keyword): bool => $this->mentions($text, $keyword)));

            if ($score > 0 && in_array($specialty, $specialties, true)) {
                $scored[] = ['specialty' => $specialty, 'summary' => $summary, 'score' => $score];
            }
        }

        usort($scored, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $best = $scored[0] ?? ['specialty' => 'Medicine', 'summary' => 'A general physician can assess this and refer you to a specialist if needed.'];
        $urgency = $this->urgency($text);

        return new TriageResult($best['specialty'], $best['summary'], $urgency, self::ADVICE[$urgency], 'rules');
    }

    private function urgency(string $text): string
    {
        foreach (self::EMERGENCY as $sign) {
            if ($this->mentions($text, $sign)) {
                return 'emergency';
            }
        }

        foreach (self::SOON as $sign) {
            if ($this->mentions($text, $sign)) {
                return 'soon';
            }
        }

        return 'routine';
    }

    private function mentions(string $text, string $phrase): bool
    {
        return preg_match('/\b'.preg_quote($phrase, '/').'/u', $text) === 1;
    }
}
