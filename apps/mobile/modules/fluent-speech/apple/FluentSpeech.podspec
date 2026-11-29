Pod::Spec.new do |s|
  s.name = 'FluentSpeech'
  s.version = '1.0.0'
  s.summary = 'Private local speech capture and analysis for FluentEra'
  s.description = s.summary
  s.license = { :type => 'Proprietary' }
  s.author = 'FluentEra'
  s.homepage = 'https://github.com/kashifnasim/FluentEra'
  s.source = { :git => 'https://github.com/kashifnasim/FluentEra.git' }
  s.platform = :ios, '16.4'
  s.static_framework = true
  s.dependency 'ExpoModulesCore'
  s.source_files = '*.swift'
  s.frameworks = 'Speech', 'AVFoundation'
  s.swift_version = '5.9'
  s.pod_target_xcconfig = { 'DEFINES_MODULE' => 'YES' }
end
