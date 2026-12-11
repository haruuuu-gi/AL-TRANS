<?php

class SecurityQuestions
{
    public const QUESTIONS = [
        'first_pet' => 'Quel était le nom de votre premier animal ?',
        'childhood_city' => 'Dans quelle ville avez-vous grandi ?',
        'childhood_nickname' => 'Quel était votre surnom durant votre enfance ?',
        'first_school' => 'Quel était le nom de votre première école ?',
        'favorite_teacher' => 'Quel était le nom de votre enseignant préféré ?',
    ];

    public static function normalize(string $answer): string
    {
        $answer = trim($answer);
        if (class_exists('Normalizer')) {
            $normalized = Normalizer::normalize($answer, Normalizer::FORM_KC);
            if (is_string($normalized)) {
                $answer = $normalized;
            }
        }
        $answer = preg_replace('/\s+/u', ' ', $answer) ?? $answer;
        return function_exists('mb_strtolower')
            ? mb_strtolower($answer, 'UTF-8')
            : strtolower($answer);
    }

    /** Returns null when no answers were provided; partial sets are invalid. */
    public static function prepare(array $input): ?array
    {
        $validationError = self::validationError($input);
        if ($validationError !== null) {
            throw new InvalidArgumentException($validationError);
        }

        $prepared = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $question = trim((string)($input['security_question_' . $slot] ?? ''));
            $answer = self::normalize((string)($input['security_answer_' . $slot] ?? ''));
            if ($question === '' && $answer === '') {
                return null;
            }
            $prepared[$slot] = [
                'question' => $question,
                'answer_hash' => password_hash($answer, PASSWORD_DEFAULT),
            ];
        }

        return $prepared;
    }

    public static function validationError(array $input): ?string
    {
        $provided = 0;
        $questions = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $question = trim((string)($input['security_question_' . $slot] ?? ''));
            $answer = self::normalize((string)($input['security_answer_' . $slot] ?? ''));
            if ($question !== '' || $answer !== '') {
                $provided++;
            }
            if ($question === '' && $answer === '') {
                continue;
            }
            if (!isset(self::QUESTIONS[$question]) || $answer === '') {
                return 'Complétez les trois questions et réponses de sécurité, ou laissez-les toutes vides.';
            }
            if (strlen($answer) > 72) {
                return 'Une réponse de sécurité est trop longue.';
            }
            $questions[] = $question;
        }
        if ($provided === 0) {
            return null;
        }
        if ($provided !== 3 || count(array_unique($questions)) !== 3) {
            return 'Choisissez trois questions différentes et fournissez chaque réponse.';
        }
        return null;
    }
}
