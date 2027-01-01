@mod @mod_quiz @quizaccess @quizaccess_pace @javascript @accessibility
Feature: Dividing the time of a quiz
  In order to finish in time without looking at the clock
  As a student
  I need to see how my time and my work go together

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | petra    | Petra     | Vogt     |
      | jonas    | Jonas     | Brandt   |
    And the following "courses" exist:
      | fullname      | shortname |
      | Electronics 1 | EL1       |
    And the following "course enrolments" exist:
      | user  | course | role           |
      | petra | EL1    | editingteacher |
      | jonas | EL1    | student        |
    And the following "activities" exist:
      | activity | name     | course | idnumber | timelimit | pace_preset |
      | quiz     | Circuits | EL1    | circuits | 3600      | coach       |
    And the following "question categories" exist:
      | contextlevel    | reference | name    |
      | Activity module | circuits  | Exam    |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext               |
      | Exam             | truefalse | Q1   | A coil stores energy.      |
      | Exam             | truefalse | Q2   | A diode blocks both ways.  |
      | Exam             | truefalse | Q3   | A resistor makes heat.     |
    And quiz "Circuits" contains the following questions:
      | question | page | maxmark |
      | Q1       | 1    | 1       |
      | Q2       | 2    | 1       |
      | Q3       | 3    | 4       |
    And quiz "Circuits" contains the following sections:
      | heading | firstslot | shuffle |
      | Basics  | 1         | 0       |
      | Power   | 3         | 0       |

  Scenario: A student plans the time and follows it
    Given I am on the "Circuits" "mod_quiz > View" page logged in as "jonas"
    And I should see "The time you spend on each question is recorded."
    When I press "Attempt quiz"
    Then I should see "You have 60 minutes for 6 marks."
    And "36 minutes" "text" should exist in the "Power" "table_row"
    And I set the field "Begin with" to "Power"
    And I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    And I should see "A resistor makes heat."
    And I press "Details"
    And I should see "This page: planned 36 minutes"
    And the "#quizaccess_pace" "css_element" should meet accessibility standards
    And I press "Flag it and go on"
    And I should see "A coil stores energy."
    And I press "Fold the pace guide"
    And "Details" "button" should not be visible
    And I reload the page
    And "Details" "button" should not be visible
    And I press "Show the pace guide"
    And "Details" "button" should be visible

  Scenario: A student switches the guide off for good
    Given I am on the "Circuits" "mod_quiz > View" page logged in as "jonas"
    When I follow "Change what you see"
    And I set the field "Show during the quiz" to "Nothing"
    And I press "Save changes"
    And I press "Attempt quiz"
    And I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    Then I should see "A coil stores energy."
    And "Details" "button" should not be visible

  Scenario: A teacher gives a question more weight and sets a milestone
    Given I am on the "Circuits" "mod_quiz > View" page logged in as "petra"
    When I follow "Weights and milestones"
    And I set the field "Weight of question 1" to "3"
    Then I should see "20.3 min" in the "Q1" "table_row"
    And I set the field "Question 2 and all before it done by this percentage of the time" to "95"
    And I press "Save changes"
    And I should see "A whole number from 1 to 89"
    And I set the field "Question 2 and all before it done by this percentage of the time" to "30"
    And I press "Save changes"
    And I should see "Running attempts use it from their next page."
    And I should see "36.0 min" in the "Q3" "table_row"
    And the "region-main" "region" should meet accessibility standards

  Scenario: Own settings appear only when they are chosen
    Given I am on the "Circuits" "quiz activity editing" page logged in as "petra"
    And I expand all fieldsets
    And "Time for checking" "select" should not be visible
    When I set the field "Pace guide" to "Own settings"
    And I set the field "Time for checking" to "20%"
    And I press "Save and display"
    And I follow "Weights and milestones"
    Then I should see "20% of it stays free for checking"
