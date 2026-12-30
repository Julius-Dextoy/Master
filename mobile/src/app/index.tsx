import { useState } from 'react';
import {
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Path } from 'react-native-svg';

import { errorMessage } from '@/api';
import { PasswordToggle } from '@/components/controls';
import { FilledUserIcon, ShieldIcon } from '@/components/icon';
import { useSession } from '@/session';
import { colors } from '@/theme';

export default function LoginScreen() {
  const { signIn, notify } = useSession();
  const insets = useSafeAreaInsets();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [isPasswordShown, setIsPasswordShown] = useState(false);

  const [isBusy, setIsBusy] = useState(false);

  const login = async () => {
    if (isBusy) {
      return;
    }

    if (!username.trim() || !password) {
      notify('Enter your username and password.');
      return;
    }

    setIsBusy(true);

    try {
      await signIn(username.trim(), password);
    } catch (error) {
      setPassword('');
      setIsBusy(false);
      notify(errorMessage(error));
    }
  };

  return (
    <KeyboardAvoidingView style={styles.page} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
        <View style={[styles.top, { height: 200 + insets.top }]}>
          <Svg style={StyleSheet.absoluteFill} width="100%" height="100%" viewBox="0 0 385 195" preserveAspectRatio="none">
            <Path d="M0 0H385C385 110 310 193 193 193S0 110 0 0z" fill={colors.white} stroke={colors.line} strokeWidth={1.5} />
          </Svg>
          <Image
            source={require('@/assets/lian-keona-logo.png')}
            style={[styles.logo, { marginTop: insets.top + 18 }]}
            accessibilityLabel="Lian Keona Lending and Finance"
          />
        </View>
        <Text style={styles.title} accessibilityRole="header">
          LOGIN
        </Text>
        <View style={styles.form}>
          <Text style={styles.label}>Username</Text>
          <View style={styles.input}>
            <FilledUserIcon />
            <TextInput
              accessibilityLabel="Username"
              value={username}
              onChangeText={setUsername}
              autoCapitalize="none"
              autoCorrect={false}
              autoComplete="username"
              style={styles.inputText}
            />
          </View>
          <Text style={styles.label}>Password</Text>
          <View style={styles.input}>
            <ShieldIcon />
            <TextInput
              accessibilityLabel="Password"
              value={password}
              onChangeText={setPassword}
              secureTextEntry={!isPasswordShown}
              autoCapitalize="none"
              autoCorrect={false}
              autoComplete="current-password"
              onSubmitEditing={login}
              style={styles.inputText}
            />
            <PasswordToggle isShown={isPasswordShown} onToggle={() => setIsPasswordShown(!isPasswordShown)} />
          </View>
          <Pressable
            accessibilityRole="button"
            onPress={login}
            disabled={isBusy}
            style={({ pressed }) => [styles.button, pressed && styles.pressed]}
          >
            <Text style={styles.buttonText}>{isBusy ? 'Please wait…' : 'Login'}</Text>
          </Pressable>
        </View>
        <Pressable
          accessibilityRole="button"
          hitSlop={12}
          onPress={() => notify('Please contact the owner or Admin/Staff to reset your password.')}
        >
          <Text style={styles.forgot}>Forgot Password ?</Text>
        </Pressable>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: colors.green },
  content: { flexGrow: 1, alignItems: 'center', paddingBottom: 50 },
  top: { width: '100%', alignItems: 'center' },
  logo: { width: 128, height: 128 },
  title: { marginTop: 24, marginLeft: 12, color: colors.white, fontSize: 46, fontWeight: '700', letterSpacing: 12 },
  form: { width: '67%', minWidth: 260, maxWidth: 360, marginTop: 14 },
  label: { marginTop: 18, marginBottom: 2, marginLeft: 3, color: colors.white, fontSize: 17 },
  input: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    height: 52,
    paddingHorizontal: 9,
    borderWidth: 1.5,
    borderColor: colors.line,
    borderRadius: 7,
    backgroundColor: colors.white,
  },
  inputText: { flex: 1, minWidth: 0, height: '100%', color: colors.text, fontSize: 17 },
  button: {
    alignItems: 'center',
    justifyContent: 'center',
    alignSelf: 'center',
    width: 164,
    height: 44,
    marginTop: 18,
    borderWidth: 1,
    borderColor: '#A8A000',
    borderRadius: 5,
    backgroundColor: colors.yellow,
  },
  pressed: { opacity: 0.8 },
  buttonText: { color: colors.greenDark, fontSize: 18, fontWeight: '700' },
  forgot: { marginTop: 60, color: colors.white, fontSize: 17 },
});
