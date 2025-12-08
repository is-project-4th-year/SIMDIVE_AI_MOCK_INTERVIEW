<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class CodeExecutionController extends Controller
{
    /**
     * Execute code with Piston HTTP API
     */
    public function executePiston(Request $request)
    {
        try {
            $code = $request->input('code');
            $language = $request->input('language', 'python');
            $version = $request->input('version', '');
            $stdin = $request->input('stdin', '');

            if (empty($code)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Code is required'
                ], 400);
            }

            Log::info('Code execution request', [
                'language' => $language,
                'code_length' => strlen($code)
            ]);

            // Use Piston HTTP API
            $result = $this->callPistonAPI($code, $language, $version, $stdin);

            return response()->json([
                'success' => true,
                'stdout' => $result['stdout'] ?? '',
                'stderr' => $result['stderr'] ?? '',
                'exitCode' => $result['exitCode'] ?? 0,
                'output' => $result['stdout'] ?? $result['stderr'] ?? '',
                'executor' => 'piston'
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
     * Execute code using local system compilers
     */
    private function executeWithLocalCompilers($code, $language, $stdin = '')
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
                    'stdout' => '',
                    'stderr' => $syntaxCheck['error'],
                    'exitCode' => 1
                ];
            }

            // Run code with input
            $execResult = $this->runCode($filepath, $language, $stdin);
            
            return [
                'stdout' => $execResult['stdout'],
                'stderr' => $execResult['stderr'],
                'exitCode' => 0
            ];

        } finally {
            if (file_exists($filepath)) {
                @unlink($filepath);
            }
        }
    }

    /**
     * LEGACY: Execute code - Interview Mode (kept for backward compatibility)
     * 
     * Modes:
     * 1. 'check' - Just check syntax/compilation (for "Run Code" button)
     * 2. 'run' - Run with user's custom input (for testing)
     * 3. 'submit' - Run against hidden test cases (for grading)
     */
    public function execute(Request $request)
    {
        try {
            $code = $request->input('code');
            $language = $request->input('language', 'python');
            $mode = $request->input('mode', 'run');
            $userInput = $request->input('user_input', '');
            $testCases = $request->input('test_cases', []);

            if (empty($code)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Code is required'
                ], 400);
            }

            Log::info('Legacy code execution request', [
                'language' => $language,
                'mode' => $mode,
                'code_length' => strlen($code)
            ]);

            // Route to appropriate execution mode
            switch ($mode) {
                case 'check':
                    $result = $this->checkCodeSyntax($code, $language);
                    break;
                
                case 'run':
                    $result = $this->runWithUserInput($code, $language, $userInput);
                    break;
                
                case 'submit':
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
                        'input' => $testCase['input'] ?? '',
                        'expected_output' => $testCase['expected_output'] ?? '',
                        'actual_output' => '',
                        'stdout' => '',
                        'stderr' => $syntaxCheck['error'],
                        'time' => '0ms',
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
    // Parse input - handle arrays, objects, and primitives
    let input = tc.input;
    if (typeof input === 'string' && input.trim().length > 0) {
      try {
        // Try to parse as JSON (for arrays/objects)
        input = JSON.parse(input);
      } catch (e) {
        // If not JSON, try to evaluate as number
        const num = Number(input);
        if (!isNaN(num)) {
          input = num;
        }
        // Otherwise keep as string
      }
    }
    
    // Call user's solution
    const result = solution(input);
    
    // Convert result to string for comparison
    let resultStr;
    if (typeof result === 'object' && result !== null) {
      resultStr = JSON.stringify(result);
    } else if (typeof result === 'number') {
      resultStr = String(result);
    } else if (typeof result === 'boolean') {
      resultStr = result ? 'true' : 'false';
    } else {
      resultStr = String(result);
    }
    testResults.push(resultStr);
  } catch (e) {
    consoleOutput.push('[ERROR] Test ' + (i + 1) + ': ' + e.message + '\\nStack: ' + e.stack);
    testResults.push('ERROR: ' + e.message);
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
import sys

test_cases = json.loads('$testCasesJson')

for i, tc in enumerate(test_cases):
    try:
        # Parse input
        input_data = tc['input']
        if isinstance(input_data, str) and input_data.strip():
            try:
                # Try to parse as JSON (for arrays/objects)
                input_data = json.loads(input_data)
            except:
                # If not JSON, try to evaluate as number
                try:
                    input_data = int(input_data)
                except:
                    try:
                        input_data = float(input_data)
                    except:
                        # Keep as string
                        pass
        
        # Call user's solution
        result = solution(input_data)
        
        # Convert result to string for comparison
        if isinstance(result, (list, dict)):
            result_str = json.dumps(result)
        elif isinstance(result, bool):
            result_str = 'true' if result else 'false'
        else:
            result_str = str(result)
        
        print(result_str)
    except Exception as e:
        print(f"Error: {str(e)}", file=sys.stderr)
PYTHON;
    }

    /**
     * Check syntax/compilation
     */
    private function checkSyntax($filepath, $language)
    {
        // Normalize language name
        $lang = strtolower(trim($language));
        
        switch ($lang) {
            case 'python':
            case 'python3':
            case 'py':
                // Check Python syntax - try multiple methods
                $pythonCmd = $this->getPythonCommand();
                $result = Process::run("$pythonCmd -m py_compile \"$filepath\" 2>&1");
                if ($result->exitCode() !== 0) {
                    return [
                        'success' => false,
                        'error' => $result->output()
                    ];
                }
                break;

            case 'javascript':
            case 'nodejs':
            case 'node':
            case 'js':
                // Check JavaScript syntax - use full path on Windows
                $nodePath = DIRECTORY_SEPARATOR === '\\' 
                    ? 'C:\Program Files\nodejs\node.exe' 
                    : 'node';
                $result = Process::run("\"$nodePath\" --check \"$filepath\" 2>&1");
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
     * Get Python command - tries multiple methods to find Python
     */
    private function getPythonCommand()
    {
        // Method 1: Try 'python' command directly
        $result = Process::run('python --version 2>&1');
        if ($result->exitCode() === 0) {
            return 'python';
        }
        
        // Method 2: Try 'python3' command
        $result = Process::run('python3 --version 2>&1');
        if ($result->exitCode() === 0) {
            return 'python3';
        }
        
        // Method 3: Try common Windows installation paths
        $commonPaths = [
            'C:\Users\\' . getenv('USERNAME') . '\AppData\Local\Programs\Python\Python313\python.exe',
            'C:\Users\\' . getenv('USERNAME') . '\AppData\Local\Programs\Python\Python312\python.exe',
            'C:\Users\\' . getenv('USERNAME') . '\AppData\Local\Programs\Python\Python311\python.exe',
            'C:\Users\\' . getenv('USERNAME') . '\AppData\Local\Programs\Python\Python310\python.exe',
            'C:\Program Files\Python313\python.exe',
            'C:\Program Files\Python312\python.exe',
            'C:\Program Files\Python311\python.exe',
            'C:\Program Files\Python310\python.exe',
            'C:\Program Files (x86)\Python313\python.exe',
            'C:\Program Files (x86)\Python312\python.exe',
            'C:\Program Files (x86)\Python311\python.exe',
            'C:\Program Files (x86)\Python310\python.exe',
        ];
        
        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                Log::info('Found Python at: ' . $path);
                return "\"$path\"";
            }
        }
        
        // Method 4: Try using 'where' command on Windows
        if (DIRECTORY_SEPARATOR === '\\') {
            $result = Process::run('where python 2>&1');
            if ($result->exitCode() === 0) {
                $pythonPath = trim($result->output());
                if (!empty($pythonPath)) {
                    Log::info('Found Python via where command: ' . $pythonPath);
                    return "\"$pythonPath\"";
                }
            }
        }
        
        // Fallback to 'python'
        Log::warning('Could not find Python in common locations, using default "python" command');
        return 'python';
    }

    /**
     * Get execution command for language
     */
    private function getExecutionCommand($filepath, $language)
    {
        // Normalize language name
        $lang = strtolower(trim($language));
        
        switch ($lang) {
            case 'python':
            case 'python3':
            case 'py':
                $pythonCmd = $this->getPythonCommand();
                return "$pythonCmd \"$filepath\"";
            
            case 'javascript':
            case 'nodejs':
            case 'node':
            case 'js':
                // Use full path on Windows
                $nodePath = DIRECTORY_SEPARATOR === '\\' 
                    ? 'C:\Program Files\nodejs\node.exe' 
                    : 'node';
                return "\"$nodePath\" \"$filepath\"";
            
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
        // Normalize language name
        $lang = strtolower(trim($language));
        
        $extensions = [
            'python' => '.py',
            'python3' => '.py',
            'py' => '.py',
            'javascript' => '.js',
            'nodejs' => '.js',
            'node' => '.js',
            'js' => '.js',
            'java' => '.java',
            'cpp' => '.cpp',
            'c++' => '.cpp',
            'c' => '.c',
            'typescript' => '.ts',
            'ts' => '.ts',
            'csharp' => '.cs',
            'cs' => '.cs',
            'go' => '.go',
            'rust' => '.rs',
            'ruby' => '.rb',
            'php' => '.php',
            'swift' => '.swift',
            'kotlin' => '.kt'
        ];

        $ext = $extensions[$lang] ?? '.txt';
        $filename = 'code_' . uniqid() . $ext;

        // For Java, use a proper class name
        if ($lang === 'java') {
            $filename = 'Solution.java';
        }

        return $filename;
    }

    /**
     * Execute code using Judge0 (Docker local)
     */
    private function executeWithJudge0($code, $language, $mode, $testCases, $userInput)
    {
        $judge0Url = env('JUDGE0_URL', 'http://localhost:2358');
        
        // Language ID mapping for Judge0
        $languageIds = [
            'javascript' => 63,  // Node.js
            'python' => 71,      // Python 3
            'java' => 62,        // Java
            'cpp' => 54,         // C++
            'c' => 50,           // C
        ];
        
        $languageId = $languageIds[$language] ?? 63;
        
        if ($mode === 'submit') {
            // Wrap code with test runner
            $wrappedCode = $this->wrapCodeWithTestRunner($code, $language, $testCases);
            
            try {
                // Submit to Judge0
                $response = \Illuminate\Support\Facades\Http::post("$judge0Url/submissions?wait=true", [
                    'source_code' => base64_encode($wrappedCode),
                    'language_id' => $languageId,
                    'stdin' => '',
                ]);
                
                $result = $response->json();
                
                // Parse output
                $stdout = base64_decode($result['stdout'] ?? '');
                $stderr = base64_decode($result['stderr'] ?? '');
                
                // Parse test results from stdout
                $parts = explode('===CONSOLE_OUTPUT===', $stdout);
                $testResultsOutput = '';
                
                if (count($parts) > 1) {
                    $remaining = $parts[1];
                    $resultParts = explode('===TEST_RESULTS===', $remaining);
                    if (count($resultParts) > 1) {
                        $testResultsOutput = trim($resultParts[1]);
                    }
                }
                
                $testOutputs = array_filter(explode("\n", $testResultsOutput));
                
                // Build results
                $results = [];
                foreach ($testCases as $index => $testCase) {
                    $input = $testCase['input'] ?? '';
                    $expectedOutput = $testCase['expected_output'] ?? '';
                    $actualOutput = isset($testOutputs[$index]) ? trim($testOutputs[$index]) : '';
                    $passed = $actualOutput === trim($expectedOutput);
                    
                    $results[] = [
                        'test_number' => $index + 1,
                        'passed' => $passed,
                        'status' => $passed ? 'Accepted' : 'Wrong Answer',
                        'input' => $input,
                        'expected_output' => $expectedOutput,
                        'actual_output' => $actualOutput,
                        'stderr' => $stderr,
                        'time' => ($result['time'] ?? 0) . 's',
                        'is_public' => $testCase['is_public'] ?? true
                    ];
                }
                
                $passedTests = count(array_filter($results, fn($r) => $r['passed']));
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'type' => 'test_results',
                        'results' => $results,
                        'total_tests' => count($results),
                        'passed_tests' => $passedTests,
                        'score' => count($results) > 0 ? round(($passedTests / count($results)) * 100) : 0,
                        'compilation_error' => null
                    ],
                    'mode' => $mode
                ]);
                
            } catch (\Exception $e) {
                Log::error('Judge0 execution error: ' . $e->getMessage());
                
                // Fallback to local compiler
                return $this->execute(new Request([
                    'code' => $code,
                    'language' => $language,
                    'mode' => $mode,
                    'test_cases' => $testCases,
                    'use_judge0' => false
                ]));
            }
        }
        
        // For other modes, use local compiler
        return $this->execute(new Request([
            'code' => $code,
            'language' => $language,
            'mode' => $mode,
            'test_cases' => $testCases,
            'user_input' => $userInput,
            'use_judge0' => false
        ]));
    }

    /**
     * Call Piston API to execute code
     * Uses the public emkc.org Piston API
     */
    private function callPistonAPI($code, $language, $version, $stdin = '')
    {
        // Use public Piston API at emkc.org
        $pistonUrl = 'https://emkc.org/api/v2/piston';
        
        try {
            // If no version provided, use a default
            if (empty($version)) {
                $version = $this->getDefaultVersion($language);
            }
            
            $response = \Illuminate\Support\Facades\Http::timeout(30)
                ->withoutVerifying()  // Disable SSL verification for emkc.org
                ->post(
                    "$pistonUrl/execute",
                    [
                        'language' => $language,
                        'version' => $version,
                        'files' => [
                            [
                                'content' => $code
                            ]
                        ],
                        'stdin' => $stdin
                    ]
                );

            if (!$response->successful()) {
                Log::error('Piston API error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception('Piston API returned error: ' . $response->status());
            }

            $data = $response->json();
            
            return [
                'stdout' => $data['run']['stdout'] ?? '',
                'stderr' => $data['run']['stderr'] ?? '',
                'exitCode' => $data['run']['code'] ?? 0,
                'signal' => $data['run']['signal'] ?? null
            ];

        } catch (\Exception $e) {
            Log::error('Piston execution failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get default version for a language
     */
    private function getDefaultVersion($language)
    {
        $defaults = [
            'python' => '3.10.0',
            'javascript' => '18.15.0',
            'java' => '15.0.2',
            'cpp' => '11.2.0',
            'c' => '11.2.0',
            'typescript' => '5.0.2',
            'csharp' => '11.0.0',
            'go' => '1.20.0',
            'rust' => '1.70.0',
            'ruby' => '3.2.0',
            'php' => '8.2.0',
            'swift' => '5.8.0',
            'kotlin' => '1.8.0'
        ];
        
        return $defaults[strtolower($language)] ?? '3.10.0';
    }

    /**
     * Get Piston supported runtimes
     */
    public function getPistonRuntimes()
    {
        $pistonUrl = env('PISTON_URL', 'http://localhost:2000');
        
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->get("$pistonUrl/api/v2/runtimes");
            
            if ($response->successful()) {
                return response()->json($response->json());
            }
            
            // Fallback to default runtimes
            return response()->json([
                'javascript' => '18.15.0',
                'python' => '3.11.2',
                'java' => '15.0.2',
                'cpp' => '11.2.0',
                'csharp' => '11.0.0'
            ]);
            
        } catch (\Exception $e) {
            Log::warning('Failed to fetch Piston runtimes: ' . $e->getMessage());
            
            // Return default runtimes
            return response()->json([
                'javascript' => '18.15.0',
                'python' => '3.11.2',
                'java' => '15.0.2',
                'cpp' => '11.2.0',
                'csharp' => '11.0.0'
            ]);
        }
    }

    /**
     * Get supported languages
     */
    public function languages()
    {
        // All languages supported by Piston
        $pistonLanguages = [
            'python' => 'Python',
            'javascript' => 'JavaScript (Node.js)',
            'java' => 'Java',
            'cpp' => 'C++',
            'c' => 'C',
            'typescript' => 'TypeScript',
            'csharp' => 'C#',
            'go' => 'Go',
            'rust' => 'Rust',
            'ruby' => 'Ruby',
            'php' => 'PHP',
            'swift' => 'Swift',
            'kotlin' => 'Kotlin'
        ];
        
        return response()->json([
            'success' => true,
            'data' => $pistonLanguages
        ]);
    }
}
