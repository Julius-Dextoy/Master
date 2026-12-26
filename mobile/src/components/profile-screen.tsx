import { useState } from 'react';
import { Pressable, StyleSheet, Text, TextInput, View } from 'react-native';

import { errorMessage, type Profile } from '@/api';
import { Field } from '@/components/controls';
import { Dialog } from '@/components/dialog';
import { Icon, type IconName } from '@/components/icon';
import { Screen } from '@/components/screen';
import { shortDate } from '@/format';
import { useSession } from '@/session';
import { colors } from '@/theme';
import { useApi } from '@/use-api';

type Draft = { contact_no: string; email: string };

/** Asks for the current password before a new one is saved (FR-079). */
function PasswordDialog({ onClose }: { onClose: () => void }) {
  const { notify, request } = useSession();
  const [current, setCurrent] = useState('');
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [error, setError] = useState('');
  const [isBusy, setIsBusy] = useState(false);

  const save = async () => {
    if (password.length < 8) {
      setError('The new password needs at least 8 characters.');
      return;
    }

    if (password !== confirmation) {
      setError('The new passwords do not match.');
      return;
    }

    setIsBusy(true);

    try {
      await request('/profile/password', {
        method: 'PUT',
        body: { current_password: current, password, password_confirmation: confirmation },
      });
      onClose();
      notify('Your password was changed.');
    } catch (failure) {
      setError(errorMessage(failure));
      setIsBusy(false);
    }
  };

  return (
    <Dialog
      title="Change Password"
      visible
      error={error}
      isBusy={isBusy}
      onCancel={onClose}
      onConfirm={save}
      confirmLabel="Save"
    >
      <Field label="Current Password" value={current} onChangeText={setCurrent} secureTextEntry autoCapitalize="none" />
      <Field label="New Password" value={password} onChangeText={setPassword} secureTextEntry autoCapitalize="none" />
      <Field
        label="Confirm New Password"
        value={confirmation}
        onChangeText={setConfirmation}
        secureTextEntry
        autoCapitalize="none"
      />
    </Dialog>
  );
}

export function ProfileScreen({ variant }: { variant: 'collector' | 'borrower' }) {
  const { notify, request } = useSession();
  const source = useApi<Profile>('/profile');
  /** The contact details being edited. Admin/Staff keep the name, birthdate and address. */
  const [draft, setDraft] = useState<Draft | null>(null);
  const [isBusy, setIsBusy] = useState(false);
  const [isPasswordOpen, setIsPasswordOpen] = useState(false);
  const profile = source.data;
  const isEditing = draft !== null;
  const isCollector = variant === 'collector';
  const theme = isCollector ? collectorStyles : borrowerStyles;

  const valueOf = (key: Exclude<keyof Profile, 'userId'>) => {
    if (draft && (key === 'contact_no' || key === 'email')) {
      return draft[key];
    }

    const value = profile?.[key] ?? '';

    return key === 'birthdate' && value ? shortDate(value) : value;
  };

  const field = (key: Exclude<keyof Profile, 'userId'>, label: string, options: { icon?: IconName; flex?: number } = {}) => (
    <View style={[styles.field, options.flex !== undefined && { flex: options.flex }]}>
      <Text style={theme.label}>{label}</Text>
      <View style={[styles.input, theme.input]}>
        {isCollector && options.icon ? <Icon name={options.icon} size={19} color="#0B5E2E" /> : null}
        <TextInput
          accessibilityLabel={label}
          value={valueOf(key)}
          editable={isEditing && !isBusy && (key === 'contact_no' || key === 'email')}
          multiline={key === 'address'}
          keyboardType={key === 'email' ? 'email-address' : key === 'contact_no' ? 'phone-pad' : 'default'}
          autoCapitalize={key === 'email' ? 'none' : 'words'}
          onChangeText={(value) => setDraft(draft && { ...draft, [key]: value })}
          style={styles.inputText}
        />
      </View>
    </View>
  );

  const editButton = (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={isEditing ? 'Stop editing' : 'Edit profile'}
      hitSlop={8}
      disabled={!profile || isBusy}
      onPress={() =>
        setDraft(isEditing || !profile ? null : { contact_no: profile.contact_no, email: profile.email ?? '' })
      }
    >
      <Icon name="edit" size={28} color={isCollector ? colors.icon : colors.white} />
    </Pressable>
  );

  const save = async () => {
    if (!draft) {
      notify('Tap the pencil first to change your mobile number or email address.');
      return;
    }

    setIsBusy(true);

    try {
      await request('/profile', { method: 'PUT', body: { contact_no: draft.contact_no.trim(), email: draft.email.trim() } });
      await source.reload();
      setDraft(null);
      notify('Your profile was updated.');
    } catch (error) {
      notify(errorMessage(error));
    } finally {
      setIsBusy(false);
    }
  };

  return (
    <Screen
      title={isCollector ? 'PROFILE' : 'Profile'}
      variant="centered"
      right={editButton}
      background={isCollector ? '#07550F' : '#0C800C'}
      source={source}
    >
      {isCollector ? (
        <View style={styles.person}>
          <View style={styles.avatar}>
            <Text style={styles.initials}>
              {profile?.firstname.charAt(0)}
              {profile?.lastname.charAt(0)}
            </Text>
          </View>
          <Text style={styles.name}>
            {profile?.firstname} {profile?.lastname}
          </Text>
          <Text style={styles.userId}>User ID: #{profile?.userId}</Text>
        </View>
      ) : null}
      <View style={theme.card}>
        <Text style={theme.section}>{isCollector ? 'PERSONAL DETAILS' : 'PERSONAL INFO'}</Text>
        <View style={styles.row}>
          {field('firstname', 'Firstname', { flex: isCollector ? 1.4 : 1 })}
          {field('middlename', 'Middlename', { flex: 1 })}
        </View>
        {field('lastname', 'Lastname')}
        <Text style={theme.section}>{isCollector ? 'CONTACT' : 'CONTACT INFO'}</Text>
        {field('contact_no', 'Mobile Number', { icon: 'phone' })}
        {field('email', 'Email Address', { icon: 'mail' })}
        <Text style={theme.section}>ADDITIONAL DETAILS</Text>
        <View style={styles.row}>
          {field('birthdate', 'Date of Birth', { icon: 'calendar', flex: 1.15 })}
          {field('address', 'Address', { icon: 'pin', flex: 1 })}
        </View>
      </View>
      <Pressable
        accessibilityRole="button"
        onPress={save}
        disabled={isBusy}
        style={({ pressed }) => [styles.save, isCollector && styles.saveOverlap, pressed && styles.pressed]}
      >
        <Text style={styles.saveText}>{isBusy ? 'PLEASE WAIT…' : 'SAVE CHANGES'}</Text>
      </Pressable>
      <Pressable accessibilityRole="button" hitSlop={8} onPress={() => setIsPasswordOpen(true)} style={styles.password}>
        <Text style={styles.passwordText}>Change Password</Text>
      </Pressable>
      {isPasswordOpen ? <PasswordDialog onClose={() => setIsPasswordOpen(false)} /> : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  person: { alignItems: 'center', marginBottom: 6 },
  avatar: {
    width: 46,
    height: 46,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 2,
    borderColor: colors.icon,
    borderRadius: 23,
    backgroundColor: '#E8F5E0',
  },
  initials: { color: colors.greenDark, fontSize: 18, fontWeight: '500' },
  name: { color: colors.white, fontSize: 22, fontWeight: '700' },
  userId: { color: colors.icon, fontSize: 14 },
  row: { flexDirection: 'row', gap: 14 },
  field: { marginBottom: 9 },
  input: { flexDirection: 'row', flexGrow: 1, alignItems: 'center', gap: 6, minHeight: 40, paddingHorizontal: 9, borderWidth: 1 },
  inputText: { flex: 1, minWidth: 0, paddingHorizontal: 0, paddingVertical: 6, color: '#333333', fontSize: 16 },
  save: {
    minHeight: 42,
    alignItems: 'center',
    justifyContent: 'center',
    alignSelf: 'center',
    marginTop: 6,
    paddingHorizontal: 24,
    borderRadius: 9,
    backgroundColor: '#FFF200',
  },
  saveOverlap: { marginTop: -21, borderRadius: 21 },
  password: { alignSelf: 'center', marginTop: 16 },
  passwordText: { color: colors.white, fontSize: 16, textDecorationLine: 'underline' },
  pressed: { opacity: 0.8 },
  saveText: { color: '#07550F', fontSize: 19, fontWeight: '600' },
});

const collectorStyles = StyleSheet.create({
  card: { marginHorizontal: 16, padding: 16, paddingBottom: 30, borderRadius: 14, backgroundColor: '#F0F6E8' },
  section: { color: '#0B5E2E', fontSize: 15, fontWeight: '700' },
  label: { marginBottom: 2, color: '#1A1A1A', fontSize: 16 },
  input: { borderColor: '#B9C8B9', borderRadius: 7, backgroundColor: '#E6EBE3' },
});

const borrowerStyles = StyleSheet.create({
  card: { marginHorizontal: 18, paddingTop: 8 },
  section: { marginTop: 8, marginBottom: 4, color: '#F2F200', fontSize: 15 },
  label: { marginBottom: 4, color: colors.white, fontSize: 16 },
  input: { borderColor: '#B9C8B9', borderRadius: 8, backgroundColor: colors.white },
});
