<?php

declare(strict_types=1);

namespace Drupal\school_term_dates\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\school_term_dates\SchoolYear;
use Drupal\school_term_dates\TermStructure;

/**
 * The term dates for one school year.
 *
 * Stores the start and end of Term A and Term B for the Autumn, Spring and
 * Summer terms. The half terms and the school year's own start and end are
 * worked out from these dates.
 */
#[FieldType(
  id: 'school_term_dates_year',
  label: new TranslatableMarkup('School year term dates'),
  description: new TranslatableMarkup('Term dates for one school year.'),
  default_widget: 'school_term_dates_year_widget',
  default_formatter: 'school_term_dates_year_formatter',
)]
class SchoolYearItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    $columns = [];
    foreach (TermStructure::dateColumns() as $column) {
      $columns[$column] = [
        'type' => 'varchar',
        'length' => 10,
      ];
    }
    return ['columns' => $columns];
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties = [];
    foreach (TermStructure::dateColumns() as $column) {
      $properties[$column] = DataDefinition::create('string')
        ->setLabel(new TranslatableMarkup('@column', ['@column' => $column]));
    }
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    return trim((string) $this->get('autumn_a_start')->getValue()) === '';
  }

  /**
   * Returns the validated school year, or NULL if the dates are not valid.
   */
  public function getSchoolYear(): ?SchoolYear {
    return SchoolYear::fromValues($this->getValue());
  }

}
