<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class CodeExecutionController extends Controller
{
    /**
     * Execute code - Interview Mode
     * 
     * Modes:
     * 1. 'check' - Just check syntax/compilation (for "Run Code" button)
     * 2. 'run' - Run with user's custom input (for testing)
     * 3. 'submit' - Run against hidden test cases (for final submission)
     */
    public function execute(Request $request)
    {
        try {
            $code = $request->input('code');
            $language = $request->input('language', 'python');
            $mode = $request->input('mode', 'run'); // 'check', 'run', 'submit'
            $userInput = $request->input('user_input', '');
            $testCases = $request->input('test_cases', []);

            if (empty($code)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Code is required'
                ], 400);
            }

            Log::info('Code execution request', [
                'language' => $language,
                'mode' => $mode,
                'code_length' => strlen($code)
            ]);

            // Route to appropriate execution mode
            switch ($mode) {
                case 'check':
                    // Just check syntax - instant feedback
                    $result = $this->checkCodeSyntax($code, $language);
                    break;
                
                case 'run':
                    // Run with user's custom input - for testing
                    $result = $this->runWithUserInput($code, $language, $userInput);
                    break;
                
                case 'submit':
                    // Run against test cases - for grading
                    $result = $this->runWithTestCases($code, $language, $testCases);
                    break;
                
                default:
                    throw new \Exception("Invalid mode: $mode");
            }

            return response()->json([
                'success' => true,
                'data' => $result,
                'mode' => $mode
            ]);

        } catch (\Exception $e) {
            Log::error('Code execution error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mode 1: Check syntax only (instant feedback)
     */
    private function checkCodeSyntax($code, $language)
    {
        $tempDir = sys_get_temp_dir();
        $filename = $this->getTempFilename($language);
        $filepath = $tempDir . DIRECTORY_SEPARATOR . $filename;

        try {
            file_put_contents($filepath, $code);
            $syntaxCheck = $this->checkSyntax($filepath, $language);
            
            return [
                'type' => 'syntax_check',
                'success' => $syntaxCheck['success'],
                'message' => $syntaxCheck['success'] 
                    ? '✓ Code compiles successfully! Ready to run.' 
                    : '✗ Compilation Error',
                'error' => $syntaxCheck['error'] ?? null
            ];
        } finally {
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
        }
    }

    /**
     * Mode 2: Run with user's custom input (for testing)
     */
    private function runWithUserInput($code, $language, $userInput)
    {
        $tempDir = sys_get_temp_dir();
        $filename = $this->getTempFilename($language);
        $filepath = $tempDir . DIRECTORY_SEPARATOR . $filename;

        try {
            file_put_contents($filepath, $code);
            
            // Check syntax first
            $syntaxCheck = $this->checkSyntax($filepath, $language);
            if (!$syntaxCheck['success']) {
                return [
                    'type' => 'run_error',
                    'success' => false,
                    'stdout' => '',
                    'stderr' => $syntaxCheck['error'],
                    'error' => 'Compilation Error',
                    'time' => '0ms'
                ];
            }

            // Run code with user input
            $execResult = $this->runCode($filepath, $language, $userInput);
            
            return [
                'type' => 'run_output',
                'success' => true,
                'stdout' => $execResult['stdout'],
                'stderr' => $execResult['stderr'],
                'time' => $execResult['time'],
                'input' => $userInput
            ];
        } finally {
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
        }
    }

    /**
     * Mode 3: Run against test cases (for final grading)
     */
    private function runWithTestCases($code, $language, $testCases)
    {
        $tempDir = sys_get_temp_dir();
        $filename = $this->getTempFilename($language);
        $filepath = $tempDir . DIRECTORY_SEPARATOR . $filename;

        try {
            // Wrap user code with test runner
            $wrappedCode = $this->wrapCodeWithTestRunner($code, $language, $testCases);
            file_put_contents($filepath, $wrappedCode);
            
            // Check syntax first
            $syntaxCheck = $this->checkSyntax($filepath, $language);
            if (!$syntaxCheck['success']) {
                $results = [];
                foreach ($testCases as $testCase) {
                    $results[] = [
                        'passed' => false,
                        'error' => 'Compilation Error',
                        'error_details' => $syntaxCheck['error'],
                        'is_public' => $testCase['is_public'] ?? false
                    ];
                }
                
                return [
                    'type' => 'test_results',
                    'results' => $results,
                    'total_tests' => count($testCases),
                    'passed_tests' => 0,
                    'score' => 0,
                    'compilation_error' => $syntaxCheck['error']
                ];
            }

            // Run wrapped code once (it runs all tests)
            $execResult = $this->runCode($filepath, $language, '');
            $output = $execResult['stdout'];
            
            // Parse console output and test results
            $parts = explode('===CONSOLE_OUTPUT===', $output);
            $consoleOutput = '';
            $testResultsOutput = '';
            
            if (count($parts) > 1) {
                $remaining = $parts[1];
                $resultParts = explode('===TEST_RESULTS===', $remaining);
                if (count($resultParts) > 1) {
                    $consoleOutput = trim($resultParts[0]);
                    $testResultsOutput = trim($resultParts[1]);
                }
            }
            
            // Parse test results (one per line)
            $testOutputs = array_filter(explode("\n", $testResultsOutput));
            
            // Build results array
            $results = [];
            foreach ($testCases as $index => $testCase) {
                try {
                    $input = $testCase['input'] ?? '';
                    $expectedOutput = $testCase['expected_output'] ?? '';
                    $isPublic = $testCase['is_public'] ?? false;
                    
                    $actualOutput = isset($testOutputs[$index]) ? trim($testOutputs[$index]) : '';
                    $expected = trim($expectedOutput);
                    $passed = $actualOutput === $expected;
                    
                    // Determine status (LeetCode-style)
                    $status = 'Accepted';
                    if (!$passed) {
                        if (!empty($execResult['stderr'])) {
                            $status = 'Runtime Error';
                        } else {
                            $status = 'Wrong Answer';
                        }
                    }
                    
                    // For public test cases, show full details
                    if ($isPublic) {
                        $results[] = [
                            'test_number' => $index + 1,
                            'passed' => $passed,
                            'status' => $status,
                            'input' => $input,
                            'expected_output' => $expected,
                            'actual_output' => $actualOutput,
                            'stderr' => $execResult['stderr'],
                            'time' => $execResult['time'],
                            'is_public' => true
                        ];
                    } else {
                        // Hidden test case - LeetCode style (show status but not details)
                        $results[] = [
                            'test_number' => $index + 1,
                            'passed' => $passed,
                            'status' => $status,
                            'time' => $execResult['time'],
                            'is_public' => false
                        ];
                    }
                } catch (\Exception $e) {
                    // If a test case fails to execute, mark it as failed but continue
                    Log::warning("Test case $index execution error: " . $e->getMessage());
                    
                    $isPublic = $testCase['is_public'] ?? false;
                    if ($isPublic) {
                        $results[] = [
                            'test_number' => $index + 1,
                            'passed' => false,
                            'status' => 'Execution Error',
                            'input' => $testCase['input'] ?? '',
                            'expected_output' => $testCase['expected_output'] ?? '',
                            'actual_output' => '',
                            'stderr' => 'Test execution error: ' . $e->getMessage(),
                            'time' => '0ms',
                            'is_public' => true
                        ];
                    } else {
                        $results[] = [
                            'test_number' => $index + 1,
                            'passed' => false,
                            'status' => 'Execution Error',
                            'time' => '0ms',
                            'is_public' => false
                        ];
                    }
                }
            }

            $passedTests = count(array_filter($results, fn($r) => $r['passed']));
            $totalTests = count($results);
            $score = $totalTests > 0 ? round(($passedTests / $totalTests) * 100) : 0;

            return [
                'type' => 'test_results',
                'results' => $results,
                'total_tests' => $totalTests,
                'passed_tests' => $passedTests,
                'score' => $score,
                'console_output' => $consoleOutput,
                'compilation_error' => null
            ];
        } finally {
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
        }
    }

    /**
     * Execute code using local compilers
     */
    private function executeWithLocalCompiler($code, $language, $testCases, $userInput)
    {
        $results = [];
        $compilationError = null;
        $syntaxError = null;

        // Create temporary file
        $tempDir = sys_get_temp_dir();
        $filename = $this->getTempFilename($language);
        $filepath = $tempDir . DIRECTORY_SEPARATOR . $filename;

        try {
            // Write code to file
            file_put_contents($filepath, $code);

            // Check syntax/compilation first
            $syntaxCheck = $this->checkSyntax($filepath, $language);
            
            if (!$syntaxCheck['success']) {
                $syntaxError = $syntaxCheck['error'];
                $compilationError = $syntaxCheck['error'];
                
                // Return compilation error for all test cases
                foreach ($testCases as $testCase) {
                    $results[] = [
                        'input' => $testCase['input'] ?? '',
                        'expected_output' => $testCase['expected_output'] ?? '',
                        'stdout' => '',
                        'stderr' => $syntaxError,
                        'error' => 'Compilation Error',
                        'error_details' => $syntaxError,
                        'passed' => false,
                        'is_public' => $testCase['is_public'] ?? true,
                        'time' => '0',
                        'memory' => '0'
                    ];
                }

                return [
                    'results' => $results,
                    'total_tests' => count($testCases),
                    'passed_tests' => 0,
                    'score' => 0,
                    'compilation_error' => $compilationError,
                    'syntax_error' => $syntaxError
                ];
            }

            // If syntax is OK, run test cases
            foreach ($testCases as $testCase) {
                $input = $testCase['input'] ?? '';
                $expectedOutput = $testCase['expected_output'] ?? '';
                
                $execResult = $this->runCode($filepath, $language, $input);
                
                $passed = trim($execResult['stdout']) === trim($expectedOutput);
                
                $results[] = [
                    'input' => $input,
                    'expected_output' => $expectedOutput,
                    'stdout' => $execResult['stdout'],
                    'stderr' => $execResult['stderr'],
                    'passed' => $passed,
                    'is_public' => $testCase['is_public'] ?? true,
                    'time' => $execResult['time'],
                    'memory' => $execResult['memory']
                ];
            }

            // Calculate score
            $passedTests = count(array_filter($results, fn($r) => $r['passed']));
            $totalTests = count($results);
            $score = $totalTests > 0 ? round(($passedTests / $totalTests) * 100) : 0;

            return [
                'results' => $results,
                'total_tests' => $totalTests,
                'passed_tests' => $passedTests,
                'score' => $score,
                'compilation_error' => null,
                'syntax_error' => null
            ];

        } finally {
            // Clean up temp file
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
        }
    }

    /**
     * Wrap user code with test runner
     */
    private function wrapCodeWithTestRunner($userCode, $language, $testCases)
    {
        switch ($language) {
            case 'javascript':
            case 'nodejs':
                return $this->wrapJavaScriptCode($userCode, $testCases);
            
            case 'python':
                return $this->wrapPythonCode($userCode, $testCases);
            
            default:
                return $userCode; // For other languages, return as-is for now
        }
    }

    /**
     * Wrap JavaScript code with test runner
     */
    private function wrapJavaScriptCode($userCode, $testCases)
    {
        // Prepare test cases with proper escaping
        $testCasesArray = [];
        foreach ($testCases as $tc) {
            $input = $tc['input'] ?? '';
            $expected = $tc['expected_output'] ?? '';
            $testCasesArray[] = [
                'input' => $input,
                'expected' => $expected
            ];
        }
        $testCasesJson = json_encode($testCasesArray, JSON_UNESCAPED_SLASHES);
        
        return <<<JS
// User's solution
$userCode

// Test runner with console capture
const testCases = $testCasesJson;
const consoleOutput = [];
const testResults = [];

// Capture console.log
const originalLog = console.log;
const originalError = console.error;

console.log = (...args) => {
  consoleOutput.push('[LOG] ' + args.map(a => typeof a === 'object' ? JSON.stringify(a) : String(a)).join(' '));
};

console.error = (...args) => {
  consoleOutput.push('[ERROR] ' + args.map(a => typeof a === 'object' ? JSON.stringify(a) : String(a)).join(' '));
};

// Run tests
testCases.forEach((tc, i) => {
  try {
    // Parse input
    let input = tc.input;
    if (typeof input === 'string') {
      try {
        input = JSON.parse(input);
      } catch (e) {
        // Use as string if not JSON
      }
    }
    
    // Call user's solution
    const result = solution(input);
    testResults.push(result);
  } catch (e) {
    consoleOutput.push('[ERROR] Test ' + (i + 1) + ': ' + e.message);
    testResults.push(null);
  }
});

// Restore console
console.log = originalLog;
console.error = originalError;

// Output results
console.log('===CONSOLE_OUTPUT===');
consoleOutput.forEach(line => console.log(line));
console.log('===TEST_RESULTS===');
testResults.forEach(result => console.log(result));
JS;
    }

    /**
     * Wrap Python code with test runner
     */
    private function wrapPythonCode($userCode, $testCases)
    {
        $testCasesJson = json_encode($testCases);
        
        return <<<PYTHON
# User's solution
$userCode

# Test runner
import json

test_cases = json.loads('$testCasesJson')

for i, tc in enumerate(test_cases):
    try:
        # Parse input
        input_data = tc['input']
        if isinstance(input_data, str):
            try:
                input_data = json.loads(input_data)
            except:
                pass
        
        result = solution(input_data)
        print(result)
    except Exception as e:
        print(f"Error: {str(e)}", file=sys.stderr)
PYTHON;
    }

    /**
     * Check syntax/compilation
     */
    private function checkSyntax($filepath, $language)
    {
        switch ($language) {
            case 'python':
                // Check Python syntax
                $result = Process::run("python -m py_compile \"$filepath\" 2>&1");
                if ($result->exitCode() !== 0) {
                    return [
                        'success' => false,
                        'error' => $result->output()
                    ];
                }
                break;

            case 'javascript':
            case 'nodejs':
                // Check JavaScript syntax
                $result = Process::run("node --check \"$filepath\" 2>&1");
                if ($result->exitCode() !== 0) {
                    return [
                        'success' => false,
                        'error' => $result->output()
                    ];
                }
                break;

            case 'java':
                // Compile Java
                $result = Process::run("javac \"$filepath\" 2>&1");
                if ($result->exitCode() !== 0) {
                    return [
                        'success' => false,
                        'error' => $result->output()
                    ];
                }
                break;

            case 'cpp':
            case 'c++':
                // Compile C++
                $outputFile = str_replace('.cpp', '.exe', $filepath);
                $result = Process::run("g++ \"$filepath\" -o \"$outputFile\" 2>&1");
                if ($result->exitCode() !== 0) {
                    return [
                        'success' => false,
                        'error' => $result->output()
                    ];
                }
                break;

            case 'c':
                // Compile C
                $outputFile = str_replace('.c', '.exe', $filepath);
                $result = Process::run("gcc \"$filepath\" -o \"$outputFile\" 2>&1");
                if ($result->exitCode() !== 0) {
                    return [
                        'success' => false,
                        'error' => $result->output()
                    ];
                }
                break;
        }

        return ['success' => true];
    }

    /**
     * Run code with input
     */
    private function runCode($filepath, $language, $input)
    {
        $startTime = microtime(true);
        
        $command = $this->getExecutionCommand($filepath, $language);
        
        // Create input file if needed
        $inputFile = null;
        if (!empty($input)) {
            $inputFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'input_' . uniqid() . '.txt';
            file_put_contents($inputFile, $input);
        }

        try {
            // Execute with timeout (5 seconds)
            if ($inputFile) {
                $result = Process::timeout(5)->run("$command < \"$inputFile\" 2>&1");
            } else {
                $result = Process::timeout(5)->run("$command 2>&1");
            }

            $endTime = microtime(true);
            $executionTime = round(($endTime - $startTime) * 1000, 2); // ms

            return [
                'stdout' => $result->output(),
                'stderr' => $result->errorOutput(),
                'time' => $executionTime . 'ms',
                'memory' => '0KB' // Not easily measurable
            ];

        } catch (\Exception $e) {
            return [
                'stdout' => '',
                'stderr' => 'Execution timeout or error: ' . $e->getMessage(),
                'time' => '5000ms',
                'memory' => '0KB'
            ];
        } finally {
            if ($inputFile && file_exists($inputFile)) {
                @unlink($inputFile);
            }
        }
    }

    /**
     * Get execution command for language
     */
    private function getExecutionCommand($filepath, $language)
    {
        switch ($language) {
            case 'python':
                return "python \"$filepath\"";
            
            case 'javascript':
            case 'nodejs':
                return "node \"$filepath\"";
            
            case 'java':
                $className = pathinfo($filepath, PATHINFO_FILENAME);
                $dir = dirname($filepath);
                return "cd \"$dir\" && java $className";
            
            case 'cpp':
            case 'c++':
                $outputFile = str_replace('.cpp', '.exe', $filepath);
                return "\"$outputFile\"";
            
            case 'c':
                $outputFile = str_replace('.c', '.exe', $filepath);
                return "\"$outputFile\"";
            
            default:
                throw new \Exception("Unsupported language: $language");
        }
    }

    /**
     * Get temp filename for language
     */
    private function getTempFilename($language)
    {
        $extensions = [
            'python' => '.py',
            'javascript' => '.js',
            'nodejs' => '.js',
            'java' => '.java',
            'cpp' => '.cpp',
            'c++' => '.cpp',
            'c' => '.c'
        ];

        $ext = $extensions[$language] ?? '.txt';
        $filename = 'code_' . uniqid() . $ext;

        // For Java, use a proper class name
        if ($language === 'java') {
            $filename = 'Solution.java';
        }

        return $filename;
    }

    /**
     * Get supported languages
     */
    public function languages()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'python' => 'Python',
                'javascript' => 'JavaScript (Node.js)',
                'java' => 'Java',
                'cpp' => 'C++',
                'c' => 'C'
            ]
        ]);
    }
}
