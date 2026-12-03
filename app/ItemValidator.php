<?php

declare(strict_types=1);

/**
 * ItemValidator — server-side validation shared by post-item.php and
 * edit-item.php. One place, one rule set.
 *
 * validate() returns [errors, fields]: `errors` is a field => message map
 * for the inline form errors; `fields` holds the trimmed, normalised
 * values ready for Item::create() / Item::update().
 */
final class ItemValidator
{
    /** @return array{0: array<string,string>, 1: array<string,mixed>} */
    public static function validate(array $input): array
    {
        $errors = [];

        $type = (string) ($input['type'] ?? '');
        if (!in_array($type, ['lost', 'found'], true)) {
            $errors['type'] = 'Please choose Lost or Found.';
        }

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            $errors['title'] = "Title can't be empty.";
        } elseif (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
            $errors['title'] = 'Title must be between 3 and 120 characters.';
        }

        $categoryId = (int) ($input['category_id'] ?? 0);
        if ($categoryId <= 0 || Category::find($categoryId) === null) {
            $errors['category_id'] = 'Please pick a category.';
        }

        $description = trim((string) ($input['description'] ?? ''));
        if (mb_strlen($description) < 10) {
            $errors['description'] = 'Describe the item in at least 10 characters.';
        }

        $location = trim((string) ($input['location'] ?? ''));
        if ($location === '' || mb_strlen($location) > 120) {
            $errors['location'] = "Location can't be empty (max 120 characters).";
        }

        $itemDate = (string) ($input['item_date'] ?? '');
        $dateOk   = $itemDate !== '' && ($ts = strtotime($itemDate)) !== false;
        if (!$dateOk) {
            $errors['item_date'] = 'Please pick a valid date.';
        } elseif ($ts > time() + 86400) {
            $errors['item_date'] = 'That date is in the future.';
        }

        $proofQuestion = trim((string) ($input['proof_question'] ?? ''));
        $proofAnswer   = trim((string) ($input['proof_answer'] ?? ''));
        if ($type === 'found') {
            if (mb_strlen($proofQuestion) < 5 || mb_strlen($proofQuestion) > 255) {
                $errors['proof_question'] = 'Write a proof question (5–255 characters), e.g. "What sticker is on the laptop?"';
            }
            if ($proofAnswer === '' || mb_strlen($proofAnswer) > 255) {
                $errors['proof_answer'] = "The correct answer can't be empty (max 255 characters).";
            }
        }

        $fields = [
            'type'           => $type,
            'title'          => $title,
            'category_id'    => $categoryId,
            'description'    => $description,
            'location'       => $location,
            'item_date'      => $dateOk ? date('Y-m-d', (int) strtotime($itemDate)) : '',
            'proof_question' => $proofQuestion,
            'proof_answer'   => $proofAnswer,
        ];

        return [$errors, $fields];
    }
}
